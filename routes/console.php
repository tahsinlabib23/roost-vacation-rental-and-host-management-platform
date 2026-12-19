<?php

use App\Services\BookingService;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('bookings:expire-requests', function (BookingService $bookings): void {
    $this->info($bookings->expireOverdueRequests().' overdue booking request(s) expired.');
})->purpose('Cancel booking requests the host did not answer in time');

Schedule::command('bookings:expire-requests')->everyFiveMinutes()->withoutOverlapping();
Schedule::command('roost:send-stay-reminders')->everyFifteenMinutes()->withoutOverlapping();
