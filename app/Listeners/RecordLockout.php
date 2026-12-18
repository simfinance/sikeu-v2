<?php

namespace App\Listeners;

use App\Models\LogAuth;
use Illuminate\Auth\Events\Lockout;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;
use Throwable;

class RecordLockout
{
    /** Satu catatan per kombinasi username dan IP dalam rentang ini (detik), sama dengan masa blokir login. */
    private const WINDOW = 60;

    public function handle(Lockout $event): void
    {
        $username = Str::lower(trim((string) $event->request->input('username')));
        $key = 'lockout-logged:'.sha1($username.'|'.$event->request->ip());

        try {
            // Selama diblokir, setiap percobaan memicu event ini. Tanpa batas, satu penyerang membanjiri tabel.
            if (! Cache::add($key, true, self::WINDOW)) {
                return;
            }
        } catch (Throwable) {
            // Cache bermasalah: tetap catat, lebih baik berlebih daripada terlewat
        }

        LogAuth::record('lockout', $username !== '' ? $username : null);
    }
}