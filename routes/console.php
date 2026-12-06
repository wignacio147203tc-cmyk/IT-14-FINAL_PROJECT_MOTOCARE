<?php

use App\Services\PmsCalculator;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

// Feature 7: send PMS reminders for services due soon.
Artisan::command('motocare:pms-reminders', function (PmsCalculator $pms) {
    $sent = $pms->sendReminders();
    $this->info("Sent {$sent} PMS reminder(s).");
})->purpose('Send PMS reminders to riders whose maintenance is due soon');

Schedule::command('motocare:pms-reminders')->dailyAt('07:00');
