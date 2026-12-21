<?php

namespace App\Http\Middleware;

use App\Models\ApiClient;
use Closure;
use DateTimeImmutable;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

class AuthenticateHmacApi
{
    private const TIMESTAMP_TOLERANCE_SECONDS = 300;

    private const REPLAY_RETENTION_SECONDS = 600;

    public function handle(Request $request, Closure $next): Response
    {
        $clientId = (string) $request->header('X-CLIENT-ID', '');
        $timestamp = (string) $request->header('X-TIMESTAMP', '');
        $requestId = (string) $request->header('X-REQUEST-ID', '');
        $signature = (string) $request->header('X-SIGNATURE', '');

        if (! $this->validHeaders($clientId, $timestamp, $requestId, $signature)) {
            return $this->reject(401, 'Header autentikasi tidak valid.');
        }

        if (! $this->timestampWithinTolerance($timestamp)) {
            return $this->reject(401, 'Timestamp autentikasi tidak valid atau kedaluwarsa.');
        }

        $client = ApiClient::query()
            ->where('client_id', $clientId)
            ->first();

        if (! $client || ! $client->isUsable()) {
            return $this->reject(401, 'Client tidak dikenal atau tidak aktif.');
        }

        try {
            $clientKey = $client->getClientKey();
        } catch (Throwable $exception) {
            report($exception);

            return $this->reject(401, 'Kredensial client tidak dapat digunakan.');
        }

        $canonicalString = implode("\n", [
            strtoupper($request->method()),
            $request->getRequestUri(),
            $timestamp,
            $requestId,
            hash('sha256', $request->getContent()),
        ]);

        $expectedSignature = hash_hmac('sha256', $canonicalString, $clientKey);

        if (! hash_equals($expectedSignature, strtolower($signature))) {
            return $this->reject(401, 'Signature tidak valid.');
        }

        $replayKey = 'api-hmac-replay:'.hash('sha256', $clientId.'|'.$requestId);

        if (! Cache::add($replayKey, true, self::REPLAY_RETENTION_SECONDS)) {
            return $this->reject(409, 'Request ID sudah pernah digunakan.');
        }

        $client->forceFill([
            'last_used_at' => now(),
        ])->save();

        $request->attributes->set('api_client', $client);

        return $next($request);
    }

    private function validHeaders(
        string $clientId,
        string $timestamp,
        string $requestId,
        string $signature
    ): bool {
        return preg_match('/\A[a-zA-Z0-9-]{1,64}\z/', $clientId) === 1
            && preg_match('/\A\d{4}-\d{2}-\d{2}T\d{2}:\d{2}:\d{2}(?:Z|[+-](?:(?:0\d|1[0-3]):[0-5]\d|14:00))\z/', $timestamp) === 1
            && preg_match('/\A[a-zA-Z0-9._:-]{8,128}\z/', $requestId) === 1
            && preg_match('/\A[a-fA-F0-9]{64}\z/', $signature) === 1;
    }

    private function timestampWithinTolerance(string $timestamp): bool
    {
        $normalized = str_ends_with($timestamp, 'Z')
            ? substr($timestamp, 0, -1).'+00:00'
            : $timestamp;

        $parsed = DateTimeImmutable::createFromFormat('!Y-m-d\TH:i:sP', $normalized);
        $errors = DateTimeImmutable::getLastErrors();

        if (! $parsed || ($errors !== false && ($errors['warning_count'] > 0 || $errors['error_count'] > 0))) {
            return false;
        }

        return abs(now()->timestamp - $parsed->getTimestamp()) <= self::TIMESTAMP_TOLERANCE_SECONDS;
    }

    private function reject(int $status, string $message): Response
    {
        return response()->json([
            'status' => false,
            'response_code' => $status === 409 ? 4090 : 4010,
            'message' => $message,
            'data' => [],
        ], $status);
    }
}
