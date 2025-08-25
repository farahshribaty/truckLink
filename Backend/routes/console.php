<?php

use App\Services\NotificationService;
use Illuminate\Foundation\Console\ClosureCommand;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    /** @var ClosureCommand $this */
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Schedule::call(function () {
    $reminderService = app(\App\Services\ReminderService::class);
    $reminderService->sendUploadDocumentReminders();
    $reminderService->sendUnassignedOrderReminders();
    $reminderService->sendPendingComplaintReminders();
    $reminderService->escalateUnansweredComplaints();
})->dailyAt('14:30');

Schedule::call(function () {
    app(NotificationService::class)->releaseExpiredSuspensions();
})->hourly();

Schedule::call(function () {
    $backupService = app(\App\Services\BackupService::class);
    $backupService->backupDatabase();
    // $backupService->cleanupOldBackups(30);
})->everyMinute();
// ->weeklyOn(1, '02:30')