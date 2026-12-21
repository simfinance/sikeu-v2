<?php

namespace App\Services;

use App\Models\SaktiDisbursementTemporary;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Throwable;

class PushSaktiDisbursementCompleted
{
    private const ENDPOINT_PATH = '/api/v1/disbursement-requests/completed';

    public function send(SaktiDisbursementTemporary $temporary): bool
    {
        if ($temporary->done_notified_at !== null)
        {
            return true;
        }

        $clientId = trim((string) config('services.sakti.client_id'));
        $clientKey = trim((string) config('services.sakti.client_key'));
        $baseUrl = rtrim(trim((string) config('services.sakti.url')), '/');

        if ($clientId === '' || $clientKey === '' || $baseUrl === '')
        {
            $this->markFailed($temporary, 'Konfigurasi koneksi SIKEU ke SAKTI belum lengkap.');

            return false;
        }

        $payload = [
            'transaction_id' => (string) $temporary->transaction_id,
            'disbursement_type' => strtoupper((string) $temporary->disbursement_type),
        ];

        $url = $baseUrl.self::ENDPOINT_PATH;
        $uri = (string) parse_url($url, PHP_URL_PATH);
        $timestamp = now()->utc()->format('Y-m-d\TH:i:s\Z');
        $requestId = (string) Str::uuid();
        $body = json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

        if ($body === false)
        {
            $this->markFailed($temporary, 'Payload notifikasi penyelesaian tidak dapat dienkode.');

            return false;
        }

        $canonicalString = implode("\n", [
            'POST',
            $uri,
            $timestamp,
            $requestId,
            hash('sha256', $body),
        ]);

        $signature = hash_hmac('sha256', $canonicalString, $clientKey);

        try
        {
            $response = Http::connectTimeout(5)
                ->timeout(15)
                ->retry(3, 500)
                ->acceptJson()
                ->withHeaders([
                    'X-CLIENT-ID' => $clientId,
                    'X-TIMESTAMP' => $timestamp,
                    'X-REQUEST-ID' => $requestId,
                    'X-SIGNATURE' => $signature,
                ])
                ->withBody($body, 'application/json')
                ->post($url);

            $responseData = $response->json();
            $successful = $response->successful()
                && is_array($responseData)
                && ($responseData['status'] ?? false) === true
                && in_array((int) ($responseData['response_code'] ?? 0), [2000, 2010], true);

            if (! $successful)
            {
                $message = 'SAKTI belum mengonfirmasi status DONE. HTTP '.$response->status().': '.$response->body();
                $this->markFailed($temporary, $message);

                return false;
            }

            $temporary->forceFill([
                'done_notified_at' => now(),
                'done_notification_error' => null,
            ])->save();

            Log::info('SIKEU: notifikasi penyelesaian pencairan berhasil dikirim ke SAKTI.', [
                'transaction_id' => $temporary->transaction_id,
                'disbursement_type' => $temporary->disbursement_type,
                'processed_type' => $temporary->processed_type,
                'processed_id' => $temporary->processed_id,
            ]);

            return true;
        }
        catch (Throwable $exception)
        {
            $this->markFailed(
                $temporary,
                get_class($exception).': '.$exception->getMessage()
            );

            Log::error('SIKEU: notifikasi penyelesaian pencairan ke SAKTI gagal.', [
                'transaction_id' => $temporary->transaction_id,
                'exception' => get_class($exception),
                'message' => $exception->getMessage(),
            ]);

            return false;
        }
    }

    private function markFailed(SaktiDisbursementTemporary $temporary, string $message): void
    {
        $temporary->forceFill([
            'done_notification_error' => mb_substr($message, 0, 60000),
        ])->save();
    }
}
