<?php

namespace App\Support;

use Illuminate\Support\Str;

/**
 * Memecah hasil Exception::getTraceAsString() (disimpan di log_error.trace) menjadi frame terstruktur,
 * agar kode aplikasi mudah dibedakan dari framework dan paket (vendor).
 */
class TraceParser
{
    public const APP = 'app';
    public const VENDOR = 'vendor';
    public const VIEW = 'view';
    public const INTERNAL = 'internal';

    /**
     * @return array<int, array{n: int, file: string|null, line: int|null, call: string, kind: string}>
     */
    public static function parse(string $trace): array
    {
        $frames = [];

        foreach (preg_split('/\R/', $trace) ?: [] as $row) {
            if (preg_match('/^#(\d+) \[internal function\]: (.*)$/', $row, $m)) {
                $frames[] = ['n' => (int) $m[1], 'file' => null, 'line' => null, 'call' => $m[2], 'kind' => self::INTERNAL];
            } elseif (preg_match('/^#(\d+) (.+?)\((\d+)\): (.*)$/', $row, $m)) {
                $file = self::relative($m[2]);

                $frames[] = [
                    'n'    => (int) $m[1],
                    'file' => $file,
                    'line' => (int) $m[3],
                    'call' => $m[4],
                    'kind' => self::kind($file),
                ];
            }
        }

        return $frames;
    }

    /** Jenis sebuah file: kode aplikasi, paket (vendor), atau Blade hasil kompilasi. */
    public static function kind(string $file): string
    {
        $file = str_replace('\\', '/', $file);

        if (str_contains($file, 'storage/framework/views/')) {
            return self::VIEW;
        }

        if (str_starts_with($file, 'vendor/') || str_contains($file, '/vendor/')) {
            return self::VENDOR;
        }

        return self::APP;
    }

    /**
     * Kelompokkan frame berurutan dari framework/paket supaya bisa dilipat. Frame kode aplikasi
     * dan Blade berdiri sendiri.
     *
     * @param  array<int, array<string, mixed>>  $frames
     * @return array<int, array<string, mixed>>
     */
    public static function group(array $frames): array
    {
        $items = [];
        $buffer = [];

        foreach ($frames as $frame) {
            if (in_array($frame['kind'], [self::VENDOR, self::INTERNAL], true)) {
                $buffer[] = $frame;

                continue;
            }

            if ($buffer !== []) {
                $items[] = ['type' => 'group', 'frames' => $buffer];
                $buffer = [];
            }

            $items[] = ['type' => 'frame', 'frame' => $frame];
        }

        if ($buffer !== []) {
            $items[] = ['type' => 'group', 'frames' => $buffer];
        }

        return $items;
    }

    /**
     * Titik awal pencarian: lokasi error jika berada di kode aplikasi, jika tidak,
     * frame kode aplikasi pertama pada trace.
     *
     * @param  array<int, array<string, mixed>>  $frames
     * @return array{file: string, line: int, from: string}|null
     */
    public static function origin(string $file, int $line, array $frames): ?array
    {
        if (self::kind($file) === self::APP) {
            return ['file' => $file, 'line' => $line, 'from' => 'exception'];
        }

        foreach ($frames as $frame) {
            if ($frame['kind'] === self::APP) {
                return ['file' => (string) $frame['file'], 'line' => (int) $frame['line'], 'from' => 'trace'];
            }
        }

        return null;
    }

    private static function relative(string $path): string
    {
        $path = str_replace('\\', '/', $path);
        $base = str_replace('\\', '/', base_path()).'/';

        return Str::startsWith($path, $base) ? Str::after($path, $base) : $path;
    }
}