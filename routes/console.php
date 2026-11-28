<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

/*
|--------------------------------------------------------------------------
| Antrean lewat scheduler (shared hosting)
|--------------------------------------------------------------------------
|
| QUEUE_RUNNER=scheduler: cron cPanel menjalankan schedule:run tiap menit,
| scheduler lalu mengosongkan antrean sekali jalan. Tidak ada proses daemon.
| Pada VPS (QUEUE_RUNNER=daemon) Supervisor yang menangani, jadi scheduler
| tidak boleh ikut menjalankan worker agar job tidak diproses dua kali.
|
*/

if (config('queue.runner') === 'scheduler') {
    Schedule::command('queue:work --stop-when-empty')
        ->everyMinute()
        ->withoutOverlapping()
        ->runInBackground();
}
