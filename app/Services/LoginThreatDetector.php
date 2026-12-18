<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Mencari pola login gagal berulang dari log_auth (24 jam terakhir).
 * Hasilnya petunjuk untuk diperiksa manusia, bukan keputusan: pegawai yang lupa password
 * atau satu IP kantor bersama (NAT) juga bisa terdeteksi.
 */
class LoginThreatDetector
{
    public const WINDOW_HOURS = 24;

    /** Percobaan gagal dari satu IP, atau terhadap satu username, yang dianggap patut dilihat. */
    public const FAILED_THRESHOLD = 5;

    /** Satu IP mencoba username sebanyak ini (dengan gagal minimal sebanyak ini) dianggap menebak akun. */
    public const USERNAME_THRESHOLD = 3;

    private const LIMIT = 5;

    /**
     * @return array{window: int, rules: array<string, int>, ips: array<int, array<string, mixed>>, users: array<int, array<string, mixed>>}
     */
    public function summary(): array
    {
        $since = now()->subHours(self::WINDOW_HOURS);

        return [
            'window' => self::WINDOW_HOURS,
            'rules'  => ['failed' => self::FAILED_THRESHOLD, 'names' => self::USERNAME_THRESHOLD],
            'ips'    => $this->suspiciousIps($since),
            'users'  => $this->targetedUsernames($since),
        ];
    }

    /** @return array<int, array<string, mixed>> */
    private function suspiciousIps(Carbon $since): array
    {
        // Ekspresi ditulis penuh (bukan alias) di HAVING dan ORDER BY agar jalan di MySQL, PostgreSQL, dan SQLite
        $failed = "SUM(CASE WHEN event = 'login_failed' THEN 1 ELSE 0 END)";
        $locked = "SUM(CASE WHEN event = 'lockout' THEN 1 ELSE 0 END)";
        $names = "COUNT(DISTINCT CASE WHEN event = 'login_failed' THEN username END)";

        return DB::table('log_auth')
            ->whereIn('event', ['login_failed', 'lockout'])
            ->where('created_at', '>=', $since)
            ->whereNotNull('ip_address')
            ->groupBy('ip_address')
            ->selectRaw("ip_address, {$failed} AS failed, {$locked} AS locked, {$names} AS names, MAX(created_at) AS last_at")
            ->havingRaw(
                "{$failed} >= ? OR {$locked} >= 1 OR ({$names} >= ? AND {$failed} >= ?)",
                [self::FAILED_THRESHOLD, self::USERNAME_THRESHOLD, self::USERNAME_THRESHOLD],
            )
            ->orderByRaw("{$failed} DESC")
            ->orderByDesc('last_at')
            ->limit(self::LIMIT)
            ->get()
            ->map(fn ($row): array => [
                'ip'     => (string) $row->ip_address,
                'failed' => (int) $row->failed,
                'locked' => (int) $row->locked,
                'names'  => (int) $row->names,
                'last'   => Carbon::parse($row->last_at),
            ])
            ->all();
    }

    /** @return array<int, array<string, mixed>> */
    private function targetedUsernames(Carbon $since): array
    {
        $rows = DB::table('log_auth')
            ->where('event', 'login_failed')
            ->where('created_at', '>=', $since)
            ->whereNotNull('username')
            ->groupBy('username')
            ->selectRaw('username, COUNT(*) AS failed, COUNT(DISTINCT ip_address) AS ips, MAX(created_at) AS last_at')
            ->havingRaw('COUNT(*) >= ?', [self::FAILED_THRESHOLD])
            ->orderByRaw('COUNT(*) DESC')
            ->orderByDesc('last_at')
            ->limit(self::LIMIT)
            ->get();

        if ($rows->isEmpty()) {
            return [];
        }

        // Apakah username-nya terdaftar? Pembeda antara "akun sungguhan yang diserang" dan "menebak username"
        $registered = User::withTrashed()
            ->whereIn('username', $rows->pluck('username')->map(fn ($name): string => Str::lower((string) $name))->all())
            ->pluck('username')
            ->map(fn ($name): string => Str::lower((string) $name))
            ->all();

        return $rows->map(fn ($row): array => [
            'username'   => (string) $row->username,
            'failed'     => (int) $row->failed,
            'ips'        => (int) $row->ips,
            'registered' => in_array(Str::lower((string) $row->username), $registered, true),
            'last'       => Carbon::parse($row->last_at),
        ])->all();
    }
}