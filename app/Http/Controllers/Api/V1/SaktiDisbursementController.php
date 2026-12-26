<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\SaktiDisbursementTemporary;
use Illuminate\Database\QueryException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use RuntimeException;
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
            'disbursement_method' => ['required', 'string', 'in:TUNAI'],
            'disbursement_type' => ['required', 'string', 'in:CASHOUT,KBS'],
            'lpj' => ['nullable', 'array'],
            'lpj.transaction_id' => ['required_with:lpj', 'string', 'max:100', 'regex:/\ASAKTI-DSP-\d{6,}\z/'],
            'lpj.request_id' => ['required_with:lpj', 'string', 'max:100'],
            'lpj.request_number' => ['required_with:lpj', 'string', 'max:100'],
            'lpj.amount_total' => ['required_with:lpj', 'integer', 'min:1'],
            'lpj.disbursement_method' => ['required_with:lpj', 'string', 'in:TUNAI'],
            'lpj.disbursement_type' => ['required_with:lpj', 'string', 'in:KBS'],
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

        if ($validator->fails())
        {
            return $this->errorResponse(422, 4220, $validator->errors()->first());
        }

        $details = $payload['details'];
        $unitCodes = collect($details)
            ->pluck('kode_unit')
            ->map(fn ($code): string => trim((string) $code))
            ->unique()
            ->values();

        if ($unitCodes->count() !== 1 || $unitCodes->first() === '')
        {
            return $this->errorResponse(
                422,
                4220,
                'Seluruh detail harus menggunakan satu kode_unit yang sama.'
            );
        }

        $computedAmount = collect($details)->sum(
            fn (array $detail): int => (int) $detail['qty'] * (int) $detail['price_suggestion']
        );

        if ($computedAmount !== (int) $payload['amount_total'])
        {
            return $this->errorResponse(
                422,
                4220,
                'Jumlah nominal detail tidak sama dengan amount_total dari SAKTI.'
            );
        }

        $client = $request->attributes->get('api_client');
        $clientId = is_object($client) ? (string) ($client->client_id ?? '') : '';

        if ($clientId === '')
        {
            return $this->errorResponse(401, 4010, 'Identitas client tidak tersedia.');
        }

        $lpjReference = $payload['lpj'] ?? null;

        if ($lpjReference !== null)
        {
            if (strtoupper((string) $payload['disbursement_type']) !== 'CASHOUT')
            {
                return $this->errorResponse(422, 4220, 'Data LPJ harus menggunakan disbursement_type CASHOUT.');
            }

            $kbsTemporary = DB::connection('db_200')
                ->table('sakti_disbursement_temporaries')
                ->where('client_id', $clientId)
                ->where('transaction_id', $lpjReference['transaction_id'])
                ->where('request_id', $lpjReference['request_id'])
                ->where('request_number', $lpjReference['request_number'])
                ->where('disbursement_type', 'KBS')
                ->where('status', 'PROCESSED')
                ->where('processed_type', 'cashtemp')
                ->first();

            if (! $kbsTemporary)
            {
                return $this->errorResponse(422, 4220, 'KBS asal LPJ belum pernah diproses kasir SIKEU atau identitasnya tidak cocok.');
            }

            $kbsTransaction = DB::connection('db_200')
                ->table('cashtemp')
                ->where('id', $kbsTemporary->processed_id)
                ->where('kode_unit', $unitCodes->first())
                ->where('is_deleted', 0)
                ->first();

            if (! $kbsTransaction)
            {
                return $this->errorResponse(422, 4220, 'Transaksi kas sementara asal LPJ tidak ditemukan atau tidak sesuai unit.');
            }

            if ((int) $lpjReference['amount_total'] !== (int) $kbsTransaction->nominal)
            {
                return $this->errorResponse(422, 4220, 'Nominal KBS asal tidak sesuai dengan referensi LPJ.');
            }

            $reportedAmount = (float) DB::connection('db_200')
                ->table('report_cashtemp')
                ->where('id_cashtemp', $kbsTransaction->id)
                ->where('is_deleted', 0)
                ->sum('nominal');

            if (round((float) $kbsTransaction->nominal - $reportedAmount, 2) <= 0)
            {
                return $this->errorResponse(409, 4090, 'KBS asal sudah seluruhnya dilaporkan dan tidak dapat menerima LPJ baru.');
            }

            $alreadyPendingOrProcessed = DB::connection('db_200')
                ->table('sakti_disbursement_temporaries')
                ->where('client_id', $clientId)
                ->where('payload->lpj->transaction_id', $lpjReference['transaction_id'])
                ->whereIn('status', ['PENDING', 'PROCESSED'])
                ->exists();

            if ($alreadyPendingOrProcessed)
            {
                return $this->errorResponse(409, 4090, 'KBS tersebut sudah memiliki LPJ lain yang sedang atau sudah diproses di SIKEU.');
            }
        }

        $employeeNumber = trim((string) $details[0]['no_pegawai']);

        try
        {
            $result = DB::connection('db_200')->transaction(function () use (
                $payload,
                $details,
                $clientId,
                $employeeNumber,
                $unitCodes
            ): array
            {
                $existing = DB::connection('db_200')
                    ->table('sakti_disbursement_receipts')
                    ->where('client_id', $clientId)
                    ->where('transaction_id', $payload['transaction_id'])
                    ->first();

                if ($existing)
                {
                    return [
                        'duplicate' => true,
                        'temporary_id' => $existing->temporary_id ? (int) $existing->temporary_id : null,
                        'legacy_cashout_id' => $existing->cashout_id ? (int) $existing->cashout_id : null,
                    ];
                }

                $employeeName = DB::connection('db_200')
                    ->table('data_karyawan')
                    ->whereRaw('TRIM(CAST(no_pegawai AS CHAR)) = ?', [$employeeNumber])
                    ->value('nama_pegawai');

                if (! $employeeName)
                {
                    throw new RuntimeException(
                        'Pegawai dengan nomor '.$employeeNumber.' tidak ditemukan pada database SIKEU.'
                    );
                }

                $storedPayload = $payload;

                if (is_array($storedPayload['lpj'] ?? null))
                {
                    $storedPayload['lpj']['note'] = preg_match(
                        '/Catatan\\s+LPJ\\s*:\\s*(.*?)(?=\\r?\\n|$)/isu',
                        (string) ($payload['notes'] ?? ''),
                        $matches
                    ) === 1
                        ? trim($matches[1])
                        : '';
                }

                $temporary = SaktiDisbursementTemporary::query()->create([
                    'client_id' => $clientId,
                    'transaction_id' => $payload['transaction_id'],
                    'request_id' => $payload['request_id'],
                    'request_number' => $payload['request_number'],
                    'request_timestamp' => Carbon::parse($payload['request_timestamp']),
                    'approved_at' => Carbon::parse($payload['approved_at']),
                    'amount_total' => (int) $payload['amount_total'],
                    'approved_amount' => (int) $payload['approved_amount'],
                    'disbursement_method' => strtoupper((string) $payload['disbursement_method']),
                    'disbursement_type' => $payload['disbursement_type'] ?? null,
                    'notes' => $payload['notes'] ?? null,
                    'no_pegawai' => $employeeNumber,
                    'customer' => trim((string) $employeeName),
                    'kode_unit' => $unitCodes->first(),
                    'payload' => $storedPayload,
                    'status' => 'PENDING',
                ]);

                DB::connection('db_200')
                    ->table('sakti_disbursement_receipts')
                    ->insert([
                        'client_id' => $clientId,
                        'transaction_id' => $payload['transaction_id'],
                        'cashout_id' => null,
                        'temporary_id' => $temporary->id,
                        'payload' => json_encode($storedPayload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);

                return [
                    'duplicate' => false,
                    'temporary_id' => (int) $temporary->id,
                    'customer' => $temporary->customer,
                    'disbursement_method' => $temporary->disbursement_method,
                    'destination' => ! empty($payload['lpj'])
                        ? 'BKK_LPJ'
                        : (strtoupper((string) $temporary->disbursement_type) === 'CASHOUT'
                            ? 'BKK'
                            : 'KAS_SEMENTARA'),
                    'approved_amount' => (int) $temporary->approved_amount,
                ];
            });

            return response()->json([
                'status' => true,
                'response_code' => $result['duplicate'] ? 2000 : 2010,
                'message' => $result['duplicate']
                    ? 'Informasi persetujuan SAKTI sudah pernah diterima.'
                    : 'Persetujuan SAKTI berhasil disimpan pada antrean temporary.',
                'data' => $result,
            ], $result['duplicate'] ? 200 : 201);
        }
        catch (QueryException $exception)
        {
            $existing = DB::connection('db_200')
                ->table('sakti_disbursement_receipts')
                ->where('client_id', $clientId)
                ->where('transaction_id', $payload['transaction_id'])
                ->first();

            if ($existing)
            {
                return response()->json([
                    'status' => true,
                    'response_code' => 2000,
                    'message' => 'Informasi persetujuan SAKTI sudah pernah diterima.',
                    'data' => [
                        'duplicate' => true,
                        'temporary_id' => $existing->temporary_id ? (int) $existing->temporary_id : null,
                        'legacy_cashout_id' => $existing->cashout_id ? (int) $existing->cashout_id : null,
                    ],
                ]);
            }

            report($exception);

            return $this->errorResponse(500, 5000, 'Gagal menyimpan informasi persetujuan SAKTI.');
        }
        catch (Throwable $exception)
        {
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
