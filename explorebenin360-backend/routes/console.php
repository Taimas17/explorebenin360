<?php

use App\Models\Booking;
use App\Services\BookingInventory;
use Illuminate\Support\Facades\Schedule;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');


Schedule::call(function () {
    Booking::where('status', 'pending')
        ->where('created_at', '<=', now()->subMinutes(BookingInventory::HOLD_MINUTES))
        ->update(['status' => 'cancelled', 'payment_status' => 'expired']);
})->name('bookings:expire')->everyMinute();
