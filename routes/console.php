<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Batalkan pesanan yang belum dikonfirmasi setelah melewati 4 jam.
Schedule::command('orders:expire-unconfirmed')->everyMinute()->withoutOverlapping();
