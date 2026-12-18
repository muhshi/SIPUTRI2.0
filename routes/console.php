<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Pengingat mulai tugas & presensi masuk
Schedule::command('piket:notify --shift=Pagi --type=start')->dailyAt('07:30');
Schedule::command('piket:notify --shift=Siang --type=start')->dailyAt('13:00');

// Pengingat selesai pelayanan & presensi selesai
Schedule::command('piket:notify --shift=Pagi --type=end')->dailyAt('11:30');
Schedule::command('piket:notify --shift=Siang --type=end')->dailyAt('15:30');
