<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Hapus log lama setiap hari pukul 02:00 (zona waktu APP_TIMEZONE). Masa simpan di config/retention.php.
Schedule::command('logs:prune')
    ->dailyAt('02:00')
    ->withoutOverlapping(30);