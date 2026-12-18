<?php

namespace App\Listeners;

use App\Models\LogAuth;
use Illuminate\Auth\Events\Logout;

class RecordLogout
{
    public function handle(Logout $event): void
    {
        LogAuth::record(
            'logout',
            $event->user?->username,
            $event->user?->getAuthIdentifier(),
        );
    }
}