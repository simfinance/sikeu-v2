<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Throwable;

class PruneLogs extends Command
{
    protected $signature = 'logs:prune {--dry-run : Hanya hitung baris yang akan dihapus, tanpa menghapus}';

    protected $description = 'Hapus catatan log lama (log_auth, log_activity, log_error) sesuai config/retention.php';

    /** Baris yang dihapus per putaran. Kecil agar tabel tidak terkunci lama. */
    private const CHUNK = 5000;

    /** Pengaman: maksimal putaran per tabel per jalan. Sisanya dilanjutkan pada jalan berikutnya. */
    private const MAX_CHUNKS = 200;

    /** [kunci config, tabel, kolom tanggal, nama tampilan] */
    private const TARGETS = [
        ['auth', 'log_auth', 'created_at', 'Log Auth'],
        ['activity', 'log_activity', 'created_at', 'Log Aktivitas'],
        ['error', 'log_error', 'last_seen_at', 'Log Error'],
    ];

    public function handle(): int
    {
        $dryRun = (bool) $this->option('dry-run');
        $rows = [];
        $total = 0;
        $failed = false;

        foreach (self::TARGETS as [$key, $table, $column, $label]) {
            $days = max(0, (int) config("retention.{$key}_days"));

            if ($days === 0) {
                $rows[] = [$label, 'Tidak dihapus', '-', 'Dinonaktifkan (0 hari)'];

                continue;
            }

            $cutoff = now()->subDays($days)->toDateTimeString();

            try {
                if ($dryRun) {
                    $count = DB::table($table)->where($column, '<', $cutoff)->count();
                    $more = false;
                } else {
                    [$count, $more] = $this->prune($table, $column, $cutoff);
                }

                $total += $count;

                $result = number_format($count, 0, ',', '.').' baris '.($dryRun ? 'akan dihapus' : 'dihapus');

                if ($more) {
                    $result .= ' (masih ada sisa, dilanjutkan pada jalan berikutnya)';
                }

                $rows[] = [$label, "{$days} hari", $cutoff, $result];
            } catch (Throwable $e) {
                // Satu tabel gagal tidak boleh menghentikan tabel lain
                $failed = true;
                $rows[] = [$label, "{$days} hari", $cutoff, 'GAGAL: '.$e->getMessage()];

                $this->note('error', "logs:prune gagal pada tabel {$table}: ".$e->getMessage());
            }
        }

        $this->table(['Log', 'Masa simpan', 'Hapus data sebelum', 'Hasil'], $rows);

        if ($dryRun) {
            $this->components->info('Mode dry-run: tidak ada data yang dihapus.');
        } elseif ($total > 0) {
            $this->note('info', "logs:prune: {$total} baris log lama dihapus.", ['hasil' => $rows]);
        }

        return $failed ? self::FAILURE : self::SUCCESS;
    }

    /**
     * Hapus per putaran lewat daftar id, supaya berjalan sama di MySQL, PostgreSQL, dan SQLite.
     *
     * @return array{0: int, 1: bool} jumlah dihapus, dan apakah masih ada sisa
     */
    private function prune(string $table, string $column, string $cutoff): array
    {
        $deleted = 0;

        for ($i = 0; $i < self::MAX_CHUNKS; $i++) {
            $ids = DB::table($table)->where($column, '<', $cutoff)->limit(self::CHUNK)->pluck('id')->all();

            if ($ids === []) {
                return [$deleted, false];
            }

            $deleted += DB::table($table)->whereIn('id', $ids)->delete();

            if (count($ids) < self::CHUNK) {
                return [$deleted, false];
            }
        }

        return [$deleted, DB::table($table)->where($column, '<', $cutoff)->exists()];
    }

    /**
     * Tulis catatan ke log file. Kegagalan menulis (misalnya izin storage/logs) tidak boleh
     * membatalkan perintah yang pekerjaannya sudah selesai: cukup beri peringatan.
     *
     * @param  array<string, mixed>  $context
     */
    private function note(string $level, string $message, array $context = []): void
    {
        try {
            Log::log($level, $message, $context);
        } catch (Throwable) {
            $this->components->warn('Catatan tidak dapat ditulis ke storage/logs/laravel.log (periksa izin file). Hasil penghapusan di atas tetap berlaku.');
        }
    }
}