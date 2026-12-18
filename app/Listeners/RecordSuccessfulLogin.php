<?php

namespace App\Listeners;

use App\Models\LogAuth;
use Illuminate\Auth\Events\Login;

class RecordSuccessfulLogin
{
    public function handle(Login $event): void
    {
        // saveQuietly: tidak memicu pencatatan aktivitas, ini bukan perubahan data oleh user
        $event->user->forceFill(['last_login_at' => now()])->saveQuietly();

        LogAuth::record('login', $event->user->username, $event->user->getAuthIdentifier());
    }
}