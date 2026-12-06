<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');


// Items past their due date and not done become "overdue" every night (needs the scheduler / cron running).
\Illuminate\Support\Facades\Schedule::call(function (): void {
    \App\Models\MeetingActionItem::query()
        ->whereIn('status', ['pending', 'in_progress'])
        ->whereNotNull('due_date')
        ->whereDate('due_date', '<', now()->toDateString())
        ->update(['status' => 'overdue']);
})->dailyAt('00:10')->name('mark-overdue-action-items');
