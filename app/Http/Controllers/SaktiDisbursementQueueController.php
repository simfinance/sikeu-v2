<?php

namespace App\Http\Controllers;

use App\Models\Cashout;
use App\Models\Cashtemp;
use App\Models\SaktiDisbursementTemporary;
use App\Services\PushSaktiDisbursementCompleted;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use Throwable;

class SaktiDisbursementQueueController extends Controller
{
    public function index(): View
    {
        return view('cashflow.sakti-queue');
    }

    public function data(): JsonResponse
    {
        $kodeUnit = $this->cashierUnit();

        $rows = SaktiDisbursementTemporary::query()
            ->where(function ($query)
            {
                $query->where('status', 'PENDING')
                    ->orWhere(function ($retryQuery)
                    {
                        $retryQuery->where('status', 'PROCESSED')
                            ->whereNull('done_notified_at');
                    });
            })
            ->when($kodeUnit !== null, function ($query) use ($kodeUnit)
            {
                $query->where('kode_unit', $kodeUnit);
            })
            ->orderBy('approved_at')
            ->orderBy('id')
            ->get();

        return response()->json([
            'data' => $rows->map(function (SaktiDisbursementTemporary $row): array
            {
                return [
                    'id' => $row->id,
                    'transaction_id' => $row->transaction_id,
                    'request_number' => $row->request_number,
                    'approved_at' => $row->approved_at?->format('d/m/Y H:i'),
                    'customer' => $row->customer,
                    'no_pegawai' => $row->no_pegawai,
                    'kode_unit' => $row->kode_unit,
                    'disbursement_method' => $row->disbursement_method,
                    'destination' => match (strtoupper((string) $row->disbursement_type)) {
                        'CASHOUT' => 'BKK',
                        'KBS' => 'Kas Sementara',
                        default => 'Jenis pencairan tidak valid',
                    },
                    'approved_amount' => (int) $row->approved_amount,
                    'approved_amount_format' => number_format((int) $row->approved_amount),
                    'notification_pending' => $row->status === 'PROCESSED' && $row->done_notified_at === null,
                    'notification_error' => $row->done_notification_error,
                    'details' => $row->payload['details'] ?? [],
                ];
            })->values(),
        ]);
    }

    public function process(
        Request $request,
        PushSaktiDisbursementCompleted $completionNotifier
    ): JsonResponse
    {
        $validated = $request->validate([
            'id' => ['required', 'integer'],
        ]);

        try
        {
            $actor = $this->cashierUser();
            $isSuperAdmin = auth()->user()->isSuperAdmin();

            if (! $isSuperAdmin && blank($actor->kode_unit))
            {
                abort(403, 'Kode unit kasir belum tersedia.');
            }

            $result = DB::connection('db_200')->transaction(function () use ($validated, $actor, $isSuperAdmin): array
            {
                $temporary = SaktiDisbursementTemporary::query()
                    ->whereKey($validated['id'])
                    ->when(! $isSuperAdmin, function ($query) use ($actor)
                    {
                        $query->where('kode_unit', $actor->kode_unit);
                    })
                    ->lockForUpdate()
                    ->firstOrFail();

                if ($temporary->status === 'PROCESSED')
                {
                    abort_unless(
                        strtoupper(trim((string) $temporary->disbursement_method)) === 'TUNAI',
                        422,
                        'Hanya pengajuan dengan metode TUNAI yang dapat mengirim notifikasi ke SAKTI.'
                    );

                    $disbursementType = strtoupper(trim((string) $temporary->disbursement_type));

                    abort_unless(
                        in_array($disbursementType, ['CASHOUT', 'KBS'], true),
                        422,
                        'Jenis pencairan SAKTI tidak valid. Notifikasi tidak dapat dikirim.'
                    );

                    $expectedProcessedType = $disbursementType === 'CASHOUT'
                        ? 'cashout'
                        : 'cashtemp';

                    $actualProcessedType = strtolower(trim((string) $temporary->processed_type));

                    abort_unless(
                        $actualProcessedType === $expectedProcessedType,
                        422,
                        'Tujuan transaksi SAKTI tidak sesuai dengan jenis pencairannya. Tujuan tersimpan: '.$actualProcessedType.'. Tujuan seharusnya: '.$expectedProcessedType.'.'
                    );

                    return [
                        'already_processed' => true,
                        'transaction_type' => (string) $temporary->processed_type,
                        'transaction_id' => (int) $temporary->processed_id,
                        'kode_transaksi' => $this->processedTransactionCode($temporary),
                    ];
                }

                abort_if($temporary->status !== 'PENDING', 422, 'Status pengajuan SAKTI tidak dapat diproses.');

                abort_unless(
                    strtoupper(trim((string) $temporary->disbursement_method)) === 'TUNAI',
                    422,
                    'Hanya pengajuan dengan metode TUNAI yang dapat diproses di SIKEU.'
                );

                $payload = $temporary->payload;
                $details = $payload['details'] ?? [];
                abort_if(empty($details), 422, 'Detail pengajuan SAKTI tidak tersedia.');

                $tanggal = $temporary->approved_at->toDateString();
                $disbursementType = strtoupper(trim((string) $temporary->disbursement_type));

                abort_unless(
                    in_array($disbursementType, ['CASHOUT', 'KBS'], true),
                    422,
                    'Jenis pencairan SAKTI tidak valid. Transaksi tidak dapat diproses.'
                );

                $destination = $disbursementType === 'CASHOUT'
                    ? 'cashout'
                    : 'cashtemp';

                if ($destination === 'cashout')
                {
                    $lastInvoice = Cashout::query()
                        ->where('kode_unit', $temporary->kode_unit)
                        ->where('is_deleted', 0)
                        ->whereMonth('tanggal', Carbon::parse($tanggal)->month)
                        ->whereYear('tanggal', Carbon::parse($tanggal)->year)
                        ->orderByDesc('kode_transaksi')
                        ->lockForUpdate()
                        ->value('kode_transaksi');

                    $sequence = $lastInvoice
                        ? (int) substr((string) $lastInvoice, 1, 3) + 1
                        : 1;

                    $kodeTransaksi = 'k'.sprintf('%03d', $sequence).Carbon::parse($tanggal)->format('my');

                    $deskripsi = collect($details)->values()->map(function (array $detail, int $index): array
                    {
                        $number = $index + 1;
                        $unitKerja = DB::connection('db_200')
                            ->table('unit_rab')
                            ->where('kode_bidang', trim((string) ($detail['kode_unit'] ?? '')))
                            ->value('id');

                        $itemDescription = trim(
                            (string) ($detail['item'] ?? '').' '.(string) ($detail['item_spesification'] ?? '')
                        );

                        return [
                            'no_bukti_'.$number => (string) ($detail['source_item_id'] ?? ''),
                            'akun_'.$number => '',
                            'deskripsi_'.$number => $itemDescription,
                            'nominal_'.$number => (int) ($detail['qty'] ?? 0) * (int) ($detail['price_suggestion'] ?? 0),
                            'unit_'.$number => $unitKerja ? (int) $unitKerja : null,
                            'kode_unit_sakti_'.$number => (string) ($detail['kode_unit'] ?? ''),
                            'qty_'.$number => (int) ($detail['qty'] ?? 0),
                            'unit_name_'.$number => (string) ($detail['unit_name'] ?? ''),
                        ];
                    })->all();

                    $transaction = Cashout::query()->create([
                        'kode_transaksi' => $kodeTransaksi,
                        'token' => sha1($kodeTransaksi.now()->format('YmdHis').$temporary->transaction_id),
                        'tanggal' => $tanggal,
                        'customer' => $temporary->customer,
                        'nominal' => (int) $temporary->approved_amount,
                        'keterangan' => trim(
                            'Persetujuan SAKTI '.$temporary->transaction_id.'. '.(string) $temporary->notes
                        ),
                        'deskripsi' => $deskripsi,
                        'status' => 0,
                        'kode_unit' => $temporary->kode_unit,
                        'created_by' => $actor->id,
                    ]);
                }
                else
                {
                    $lastInvoice = Cashtemp::query()
                        ->where('kode_unit', $temporary->kode_unit)
                        ->where('is_deleted', 0)
                        ->whereMonth('tanggal', Carbon::parse($tanggal)->month)
                        ->whereYear('tanggal', Carbon::parse($tanggal)->year)
                        ->orderByDesc('kode_transaksi')
                        ->lockForUpdate()
                        ->value('kode_transaksi');

                    $sequence = $lastInvoice
                        ? (int) substr((string) $lastInvoice, 1, 3) + 1
                        : 1;

                    $kodeTransaksi = 'c'.sprintf('%03d', $sequence).Carbon::parse($tanggal)->format('my');

                    $transaction = Cashtemp::query()->create([
                        'token' => strtoupper(sha1($kodeTransaksi.now()->format('YmdHis').$temporary->transaction_id)),
                        'kode_transaksi' => $kodeTransaksi,
                        'tanggal' => $tanggal,
                        'jenis_cust' => 'usk',
                        'customer' => $temporary->no_pegawai,
                        'nominal' => (int) $temporary->approved_amount,
                        'keterangan' => trim(
                            'Persetujuan SAKTI '.$temporary->transaction_id.'. '.(string) $temporary->notes
                        ),
                        'status' => 0,
                        'kode_unit' => $temporary->kode_unit,
                        'created_by' => $actor->id,
                    ]);
                }

                $temporary->update([
                    'status' => 'PROCESSED',
                    'processed_type' => $destination,
                    'processed_id' => $transaction->id,
                    'processed_by' => $actor->id,
                    'processed_at' => now(),
                ]);

                return [
                    'already_processed' => false,
                    'transaction_type' => $destination,
                    'transaction_id' => $transaction->id,
                    'kode_transaksi' => $transaction->kode_transaksi,
                ];
            });

            $temporary = SaktiDisbursementTemporary::query()->findOrFail($validated['id']);
            $notificationSent = $completionNotifier->send($temporary);

            if (! $notificationSent)
            {
                return response()->json([
                    'status' => false,
                    'message' => 'Transaksi berhasil disimpan di SIKEU, tetapi notifikasi DONE ke SAKTI belum berhasil dikirim. Silakan ulangi pengiriman notifikasi dari antrean.',
                    'data' => $result,
                ], 502);
            }

            $destinationLabel = $result['transaction_type'] === 'cashout'
                ? 'BKK'
                : 'Kas Sementara';

            return response()->json([
                'status' => true,
                'message' => $result['already_processed']
                    ? 'Notifikasi penyelesaian transaksi berhasil dikirim ulang ke SAKTI.'
                    : $destinationLabel.' berhasil disimpan dan status DONE berhasil dikirim ke SAKTI.',
                'data' => $result,
            ]);
        }
        catch (Throwable $exception)
        {
            report($exception);

            return response()->json([
                'status' => false,
                'message' => $exception->getMessage(),
            ], 422);
        }
    }

    private function processedTransactionCode(SaktiDisbursementTemporary $temporary): string
    {
        if ($temporary->processed_type === 'cashout')
        {
            return (string) Cashout::query()
                ->whereKey($temporary->processed_id)
                ->value('kode_transaksi');
        }

        if ($temporary->processed_type === 'cashtemp')
        {
            return (string) Cashtemp::query()
                ->whereKey($temporary->processed_id)
                ->value('kode_transaksi');
        }

        return '-';
    }

    private function cashierUser(): object
    {
        $username = mb_strtolower(trim((string) auth()->user()->username));

        $user = DB::connection('db_200')
            ->table('users_simpia')
            ->whereRaw('LOWER(TRIM(username)) = ?', [$username])
            ->first([
                'id',
                'kode_unit',
            ]);

        if (! $user)
        {
            abort(403, 'Data kasir tidak ditemukan pada database SIKEU.');
        }

        return $user;
    }

    private function cashierUnit(): ?string
    {
        $user = $this->cashierUser();

        if (auth()->user()->isSuperAdmin())
        {
            return null;
        }

        return (string) ($user->kode_unit ?? '');
    }
}
