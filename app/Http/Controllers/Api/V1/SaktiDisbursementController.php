<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Cashout;
use Illuminate\Database\QueryException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Throwable;

class SaktiDisbursementController extends Controller
{
    public function approved(Request $request): JsonResponse
    {
        $payload = $request->json()->all();

        $validator = Validator::make($payload, [
            'transaction_id' => ['required', 'string', 'max:100', 'regex:/\ASAKTI-DSP-\d{6,}\z/'],
            'request_id' => ['required', 'string', 'max:100'],
            'request_number' => ['required', 'string', 'max:100'],
            'request_timestamp' => ['required', 'date'],
            'approved_at' => ['required', 'date'],
            'amount_total' => ['required', 'integer', 'min:1'],
            'approved_amount' => ['required', 'integer', 'min:1'],
            'disbursement_method' => ['required', 'string', 'max:50'],
            'disbursement_type' => ['nullable', 'string', 'max:100'],
            'notes' => ['nullable', 'string', 'max:1000'],
            'details' => ['required', 'array', 'min:1', 'max:100'],
            'details.*.source_item_id' => ['required', 'string', 'max:100'],
            'details.*.item' => ['required', 'string', 'max:1000'],
            'details.*.item_spesification' => ['nullable', 'string', 'max:1000'],
            'details.*.qty' => ['required', 'integer', 'min:1'],
            'details.*.price_suggestion' => ['required', 'integer', 'min:1'],
            'details.*.unit_name' => ['required', 'string', 'max:150'],
            'details.*.kode_unit' => ['required', 'string', 'max:150'],
            'details.*.no_pegawai' => ['required', 'string', 'max:50'],
        ]);

        if ($validator->fails()) {
            return $this->errorResponse(422, 4220, $validator->errors()->first());
        }

        $details = $payload['details'];
        $unitCodes = collect($details)
            ->pluck('kode_unit')
            ->map(fn ($code): string => trim((string) $code))
            ->unique()
            ->values();

        if ($unitCodes->count() !== 1 || $unitCodes->first() === '') {
            return $this->errorResponse(
                422,
                4220,
                'Seluruh detail harus menggunakan satu kode_unit yang sama.'
            );
        }

        $computedAmount = collect($details)->sum(
            fn (array $detail): int => (int) $detail['qty'] * (int) $detail['price_suggestion']
        );

        if ($computedAmount !== (int) $payload['amount_total']) {
            return $this->errorResponse(
                422,
                4220,
                'Jumlah nominal detail tidak sama dengan amount_total dari SAKTI.'
            );
        }

        if ((int) $payload['approved_amount'] > (int) $payload['amount_total']) {
            return $this->errorResponse(
                422,
                4220,
                'Nominal persetujuan tidak boleh melebihi nominal pengajuan.'
            );
        }

        $client = $request->attributes->get('api_client');
        $clientId = is_object($client) ? (string) ($client->client_id ?? '') : '';

        if ($clientId === '') {
            return $this->errorResponse(401, 4010, 'Identitas client tidak tersedia.');
        }

        try {
            $result = DB::connection('db_200')->transaction(function () use ($payload, $details, $unitCodes, $clientId): array {
                $existing = DB::connection('db_200')
                    ->table('sakti_disbursement_receipts')
                    ->where('client_id', $clientId)
                    ->where('transaction_id', $payload['transaction_id'])
                    ->first();

                if ($existing) {
                    return [
                        'duplicate' => true,
                        'cashout_id' => (int) $existing->cashout_id,
                    ];
                }

                $approvedAt = Carbon::parse($payload['approved_at']);
                $kodeUnit = $unitCodes->first();

                $employeeNumber = trim((string) $details[0]['no_pegawai']);
                $createdBy = DB::connection('db_200')
                    ->table('users')
                    ->where('no_pegawai', $employeeNumber)
                    ->value('id');

                if (! $createdBy) {
                    throw new \RuntimeException(
                        'Pengguna SIKEU dengan no_pegawai '.$employeeNumber.' tidak ditemukan.'
                    );
                }

                $lastInvoice = Cashout::query()
                    ->where('kode_unit', $kodeUnit)
                    ->where('is_deleted', 0)
                    ->whereMonth('tanggal', $approvedAt->month)
                    ->whereYear('tanggal', $approvedAt->year)
                    ->orderByDesc('kode_transaksi')
                    ->lockForUpdate()
                    ->value('kode_transaksi');

                $sequence = $lastInvoice
                    ? (int) substr((string) $lastInvoice, 1, 3) + 1
                    : 1;

                $kodeTransaksi = 'k'.sprintf('%03d', $sequence).$approvedAt->format('my');

                $deskripsi = collect($details)->values()->map(function (array $detail, int $index): array {
                    $number = $index + 1;
                    $unitKerja = DB::connection('db_200')
                        ->table('unit_rab')
                        ->where('kode_bidang', trim((string) $detail['kode_unit']))
                        ->value('id');

                    $itemDescription = trim(
                        (string) $detail['item'].' '.(string) ($detail['item_spesification'] ?? '')
                    );

                    return [
                        'no_bukti_'.$number => (string) $detail['source_item_id'],
                        'akun_'.$number => '',
                        'deskripsi_'.$number => $itemDescription,
                        'nominal_'.$number => (int) $detail['qty'] * (int) $detail['price_suggestion'],
                        'unit_'.$number => $unitKerja ? (int) $unitKerja : null,
                        'kode_unit_sakti_'.$number => (string) $detail['kode_unit'],
                        'qty_'.$number => (int) $detail['qty'],
                        'unit_name_'.$number => (string) $detail['unit_name'],
                    ];
                })->all();

                $cashout = Cashout::query()->create([
                    'kode_transaksi' => $kodeTransaksi,
                    'token' => sha1($kodeTransaksi.now()->format('YmdHis').$payload['transaction_id']),
                    'tanggal' => $approvedAt->toDateString(),
                    'customer' => (string) $payload['request_number'],
                    'nominal' => (int) $payload['approved_amount'],
                    'keterangan' => trim(
                        'Persetujuan SAKTI '.$payload['transaction_id'].'. '.(string) ($payload['notes'] ?? '')
                    ),
                    'deskripsi' => $deskripsi,
                    'status' => 0,
                    'kode_unit' => $kodeUnit,
                    'created_by' => $createdBy,
                ]);

                DB::connection('db_200')
                    ->table('sakti_disbursement_receipts')
                    ->insert([
                        'client_id' => $clientId,
                        'transaction_id' => $payload['transaction_id'],
                        'cashout_id' => $cashout->id,
                        'payload' => json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);

                return [
                    'duplicate' => false,
                    'cashout_id' => (int) $cashout->id,
                    'kode_transaksi' => (string) $cashout->kode_transaksi,
                    'nominal' => (int) $cashout->nominal,
                ];
            });

            return response()->json([
                'status' => true,
                'response_code' => $result['duplicate'] ? 2000 : 2010,
                'message' => $result['duplicate']
                    ? 'Informasi persetujuan SAKTI sudah pernah diterima.'
                    : 'Persetujuan SAKTI berhasil diterima sebagai draft BKK.',
                'data' => $result,
            ], $result['duplicate'] ? 200 : 201);
        } catch (QueryException $exception) {
            $existing = DB::connection('db_200')
                ->table('sakti_disbursement_receipts')
                ->where('client_id', $clientId)
                ->where('transaction_id', $payload['transaction_id'])
                ->first();

            if ($existing) {
                return response()->json([
                    'status' => true,
                    'response_code' => 2000,
                    'message' => 'Informasi persetujuan SAKTI sudah pernah diterima.',
                    'data' => [
                        'duplicate' => true,
                        'cashout_id' => (int) $existing->cashout_id,
                    ],
                ]);
            }

            report($exception);

            return $this->errorResponse(500, 5000, 'Gagal menyimpan informasi persetujuan SAKTI.');
        } catch (Throwable $exception) {
            report($exception);

            return $this->errorResponse(422, 4220, $exception->getMessage());
        }
    }

    private function errorResponse(int $httpStatus, int $responseCode, string $message): JsonResponse
    {
        return response()->json([
            'status' => false,
            'response_code' => $responseCode,
            'message' => $message,
            'data' => [],
        ], $httpStatus);
    }
}
