<?php

namespace App\Services;

use Carbon\CarbonInterface;
use Illuminate\Database\LostConnectionException;
use Illuminate\Database\QueryException;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use PDOException;
use Throwable;

/**
 * Mencatat error yang harus ditangani programmer ke tabel log_error.
 *
 * - Exception database tidak ditulis ke tabel, hanya ke log file Laravel.
 * - Jika penulisan ke tabel gagal, fallback ke log file.
 * - Tidak boleh melempar exception baru (kita sedang berada di dalam exception handler).
 */
class ErrorLogger
{
    private const MASK = '********';

    /** Key input yang mengandung salah satu kata ini nilainya disamarkan. */
    private const SENSITIVE_KEYS = [
        'password', 'passwd', 'token', 'secret', 'authorization',
        'api_key', 'apikey', 'credential', 'cookie',
    ];

    private static bool $busy = false;

    public function report(Throwable $e): void
    {
        if (self::$busy) {
            $this->toFile($e, null, 'Error saat pencatatan error');

            return;
        }

        self::$busy = true;

        try {
            $fingerprint = $this->fingerprint($e);
            $code = Str::upper(substr($fingerprint, 0, 8));

            // Disimpan di request agar halaman error bisa menampilkan kodenya
            $this->rememberCode($code);

            if ($this->isDatabaseError($e)) {
                $this->toFile($e, $code, 'Error database, tidak dicatat ke log_error');

                return;
            }

            try {
                $this->store($e, $fingerprint);
            } catch (Throwable $failure) {
                $this->toFile($e, $code, 'Gagal menulis log_error ('.$failure->getMessage().')');
            }
        } catch (Throwable $failure) {
            $this->toFile($e, null, 'ErrorLogger gagal ('.$failure->getMessage().')');
        } finally {
            self::$busy = false;
        }
    }

    private function store(Throwable $e, string $fingerprint): void
    {
        $context = $this->context();
        $now = now();

        // Konteks kemunculan terbaru; ikut diperbarui setiap error yang sama muncul lagi
        $latest = [
            'message'    => Str::limit($e->getMessage(), 5000, '...'),
            'url'        => Str::limit($context['url'], 2000, ''),
            'method'     => $context['method'],
            'user_id'    => $context['user_id'],
            'ip_address' => $context['ip_address'],
            'payload'    => $context['payload'],
        ];

        if ($this->bump($fingerprint, $latest, $now) > 0) {
            return;
        }

        try {
            DB::table('log_error')->insert($latest + [
                'fingerprint'     => $fingerprint,
                'exception_class' => Str::limit(get_class($e), 250, ''),
                'file'            => Str::limit($this->relativePath($e->getFile()), 250, ''),
                'line'            => $e->getLine(),
                'trace'           => Str::limit($e->getTraceAsString(), 16000, '...'),
                'occurrences'     => 1,
                'status'          => 'open',
                'first_seen_at'   => $now,
                'last_seen_at'    => $now,
            ]);
        } catch (UniqueConstraintViolationException) {
            // Request lain baru saja menyisipkan fingerprint yang sama
            $this->bump($fingerprint, $latest, $now);
        }
    }

    /**
     * Tambah hitungan kemunculan. Error yang sudah 'resolved' dibuka kembali.
     *
     * @param  array<string, mixed>  $latest
     */
    private function bump(string $fingerprint, array $latest, CarbonInterface $now): int
    {
        return DB::table('log_error')
            ->where('fingerprint', $fingerprint)
            ->update($latest + [
                'occurrences'  => DB::raw('occurrences + 1'),
                'status'       => 'open',
                'last_seen_at' => $now,
            ]);
    }

    private function fingerprint(Throwable $e): string
    {
        $origin = $this->relativePath($e->getFile()).':'.$e->getLine();

        // Exception dari vendor: tambahkan frame aplikasi pertama agar bug berbeda tidak menyatu
        if (str_starts_with($origin, 'vendor'.DIRECTORY_SEPARATOR)) {
            $origin .= '|'.$this->firstAppFrame($e);
        }

        return hash('sha256', get_class($e).'|'.$origin);
    }

    private function firstAppFrame(Throwable $e): string
    {
        $vendor = DIRECTORY_SEPARATOR.'vendor'.DIRECTORY_SEPARATOR;

        foreach ($e->getTrace() as $frame) {
            if (isset($frame['file']) && ! str_contains($frame['file'], $vendor)) {
                return $this->relativePath($frame['file']).':'.($frame['line'] ?? 0);
            }
        }

        return '';
    }

    private function relativePath(string $path): string
    {
        return Str::after($path, base_path().DIRECTORY_SEPARATOR);
    }

    /** Error database dicatat ke log file, bukan ke tabel (database mungkin yang bermasalah). */
    private function isDatabaseError(Throwable $e): bool
    {
        for ($current = $e; $current !== null; $current = $current->getPrevious()) {
            if ($current instanceof QueryException
                || $current instanceof PDOException
                || $current instanceof LostConnectionException) {
                return true;
            }
        }

        return false;
    }

    /**
     * @return array{url: string, method: string, user_id: int|string|null, ip_address: string|null, payload: string|null}
     */
    private function context(): array
    {
        if (app()->runningInConsole()) {
            return [
                'url'        => 'artisan '.($_SERVER['argv'][1] ?? ''),
                'method'     => 'CLI',
                'user_id'    => null,
                'ip_address' => null,
                'payload'    => null,
            ];
        }

        $request = request();

        return [
            'url'        => $request->url(), // tanpa query string; query ada di payload (sudah di-mask)
            'method'     => $request->method(),
            'user_id'    => $this->userId($request),
            'ip_address' => $request->ip(),
            'payload'    => $this->encodePayload($request->input()),
        ];
    }

    private function userId(Request $request): int|string|null
    {
        try {
            return $request->user()?->getAuthIdentifier();
        } catch (Throwable) {
            return null;
        }
    }

    /** @param  array<string, mixed>  $input */
    private function encodePayload(array $input): ?string
    {
        if ($input === []) {
            return null;
        }

        $json = json_encode(
            $this->mask($input),
            JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PARTIAL_OUTPUT_ON_ERROR,
        );

        if ($json === false) {
            return null;
        }

        if (strlen($json) > 60000) {
            return json_encode(['_dipotong' => true, 'keys' => array_slice(array_keys($input), 0, 50)]) ?: null;
        }

        return $json;
    }

    private function mask(mixed $data, int $depth = 0): mixed
    {
        if (is_array($data)) {
            if ($depth >= 5) {
                return '[dipotong]';
            }

            $result = [];
            $count = 0;

            foreach ($data as $key => $value) {
                if (++$count > 50) {
                    $result['...'] = 'dipotong';
                    break;
                }

                $result[$key] = Str::contains(Str::lower((string) $key), self::SENSITIVE_KEYS)
                    ? self::MASK
                    : $this->mask($value, $depth + 1);
            }

            return $result;
        }

        if (is_string($data)) {
            return Str::limit($data, 500, '...');
        }

        if (is_scalar($data) || $data === null) {
            return $data;
        }

        return '['.get_debug_type($data).']';
    }

    private function rememberCode(string $code): void
    {
        try {
            request()->attributes->set('error_code', $code);
        } catch (Throwable) {
            // abaikan: kode hanya untuk ditampilkan di halaman error
        }
    }

    private function toFile(Throwable $e, ?string $code, string $reason): void
    {
        try {
            Log::error('['.($code ?? '-').'] '.$reason.': '.$e->getMessage(), [
                'error_code' => $code,
                'exception'  => $e,
            ]);
        } catch (Throwable) {
            // Log file pun gagal (misalnya izin folder). Pilihan terakhir: log PHP bawaan.
            error_log('['.($code ?? '-').'] '.$reason.': '.get_class($e).': '.$e->getMessage());
        }
    }
}