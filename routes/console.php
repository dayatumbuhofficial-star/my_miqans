<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Automated Daily SPP Billing Reminder & Overdue Check (08:00 WIB)
Schedule::command('miqa:send-billing-reminders')
    ->dailyAt('08:00')
    ->timezone('Asia/Jakarta')
    ->withoutOverlapping();

// Automated Daily Academic Calendar In-App SPP Reminders (07:30 WIB — Pure In-App)
Schedule::command('miqa:dispatch-academic-spp-reminders')
    ->dailyAt('07:30')
    ->timezone('Asia/Jakarta')
    ->withoutOverlapping();
