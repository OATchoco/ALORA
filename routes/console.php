<?php

use App\Services\DailyAttendanceSimulationService;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('alora:simulate-attendance', function (DailyAttendanceSimulationService $simulator): void {
    $result = $simulator->syncUpToNow();
    $this->info("Synced live shift attendance (MYT): {$result['clocked_in']} clock-in(s), {$result['clocked_out']} clock-out(s).");
})->purpose('Auto-generate realistic real-time clock-in/out logs around scheduled shift times');

Schedule::command('alora:simulate-attendance')->everyFiveMinutes();
