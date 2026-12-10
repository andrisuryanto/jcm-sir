<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Schedule::command('notifications:prune --days=90')
    ->dailyAt('02:00')
    ->withoutOverlapping(10)
    ->description('Hapus notifikasi lebih dari 90 hari');
