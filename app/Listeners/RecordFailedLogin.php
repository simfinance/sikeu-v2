<?php

namespace App\Listeners;

use App\Models\LogAuth;
use Illuminate\Auth\Events\Failed;

class RecordFailedLogin
{
    public function handle(Failed $event): void
    {
        // Jangan pernah mencatat $event->credentials['password']
        LogAuth::record(
            'login_failed',
            $event->credentials['username'] ?? null,
            $event->user?->getAuthIdentifier(),
        );
    }
}