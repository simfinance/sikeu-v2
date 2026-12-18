<?php

namespace App\Services;

use Illuminate\Support\Str;
use Throwable;

/**
 * Mencari kode error di file log Laravel (storage/logs/*.log).
 *
 * Dipakai karena error database hanya dicatat ke file log, bukan ke tabel log_error. Kode error
 * ditulis ErrorLogger dengan awalan [KODE] di file log. Pencarian dibatasi (3 file terbaru,
 * 4 MB terakhir tiap file) agar tidak memberatkan server.
 */
class LogFileSearch
{
    private const MAX_FILES = 3;

    private const TAIL_BYTES = 4_000_000;

    private const MAX_ENTRIES = 3;

    private const MAX_ENTRY_CHARS = 8000;

    /**
     * @return array<int, array{file: string, time: string|null, text: string}>
     */
    public function find(string $code): array
    {
        try {
            $files = glob(storage_path('logs/*.log')) ?: [];

            usort($files, fn (string $a, string $b): int => (filemtime($b) ?: 0) <=> (filemtime($a) ?: 0));

            $marker = '['.Str::upper($code).']';
            $found = [];

            foreach (array_slice($files, 0, self::MAX_FILES) as $file) {
                foreach ($this->entries($file) as $entry) {
                    if (! str_contains($entry, $marker)) {
                        continue;
                    }

                    preg_match('/^\[([^\]]+)\]/', $entry, $time);

                    $found[] = [
                        'file' => basename($file),
                        'time' => $time[1] ?? null,
                        'text' => Str::limit(trim($entry), self::MAX_ENTRY_CHARS, "\n... (dipotong)"),
                    ];

                    if (count($found) >= self::MAX_ENTRIES) {
                        break 2;
                    }
                }
            }

            return $found;
        } catch (Throwable) {
            return [];
        }
    }

    /**
     * Entri log terbaru lebih dulu. Satu entri dimulai dari baris berawalan [tanggal jam] dan
     * mencakup baris-baris trace di bawahnya.
     *
     * @return array<int, string>
     */
    private function entries(string $file): array
    {
        $size = filesize($file);

        if (! $size) {
            return [];
        }

        $handle = fopen($file, 'rb');

        if ($handle === false) {
            return [];
        }

        $offset = max(0, $size - self::TAIL_BYTES);

        try {
            if ($offset > 0) {
                fseek($handle, $offset);
            }

            $chunk = stream_get_contents($handle);
        } finally {
            fclose($handle);
        }

        if ($chunk === false || $chunk === '') {
            return [];
        }

        $parts = preg_split('/(?=^\[\d{4}-\d{2}-\d{2}[ T]\d{2}:\d{2}:\d{2})/m', $chunk, -1, PREG_SPLIT_NO_EMPTY) ?: [];

        // Potongan pertama kemungkinan terpotong di tengah entri
        if ($offset > 0) {
            array_shift($parts);
        }

        return array_reverse($parts);
    }
}