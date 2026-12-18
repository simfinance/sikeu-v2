<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Sesi login milik seorang user. Hanya untuk SESSION_DRIVER=database; driver lain tidak dapat didaftar.
 * ID sesi adalah kredensial login, jadi tidak pernah dikembalikan ke pemanggil untuk ditampilkan.
 */
class SessionService
{
    public function supported(): bool
    {
        return config('session.driver') === 'database';
    }

    /**
     * Sesi yang masih berlaku milik user, terbaru lebih dulu.
     *
     * @return array<int, array{user_agent: string|null, ip: string|null, last_activity: Carbon, current: bool}>
     */
    public function activeFor(User $user, string $currentId): array
    {
        if (! $this->supported()) {
            return [];
        }

        try {
            return $this->table()
                ->where('user_id', $user->getKey())
                ->where('last_activity', '>=', $this->validSince())
                ->orderByDesc('last_activity')
                ->get(['id', 'ip_address', 'user_agent', 'last_activity'])
                ->map(fn ($row): array => [
                    'user_agent'    => $row->user_agent,
                    'ip'            => $row->ip_address,
                    'last_activity' => Carbon::createFromTimestamp((int) $row->last_activity),
                    'current'       => hash_equals($currentId, (string) $row->id),
                ])
                ->all();
        } catch (Throwable $e) {
            Log::warning("Gagal membaca sesi user #{$user->getKey()}: ".$e->getMessage());

            return [];
        }
    }

    /**
     * Akhiri semua sesi user kecuali yang sedang dipakai.
     *
     * @return int jumlah sesi yang masih berlaku dan diakhiri (baris kedaluwarsa ikut dibersihkan tanpa dihitung)
     */
    public function endOthers(User $user, string $currentId): int
    {
        if (! $this->supported()) {
            return 0;
        }

        try {
            $others = $this->table()
                ->where('user_id', $user->getKey())
                ->where('id', '!=', $currentId);

            $active = (clone $others)->where('last_activity', '>=', $this->validSince())->count();

            $others->delete();

            return $active;
        } catch (Throwable $e) {
            Log::warning("Gagal mengakhiri sesi user #{$user->getKey()}: ".$e->getMessage());

            return 0;
        }
    }

    private function validSince(): int
    {
        return now()->subMinutes((int) config('session.lifetime'))->timestamp;
    }

    private function table(): \Illuminate\Database\Query\Builder
    {
        return DB::connection(config('session.connection'))->table(config('session.table', 'sessions'));
    }
}