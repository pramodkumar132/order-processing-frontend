<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Notification service's scheduled job (separate from the saga).
// withoutOverlapping guards a single instance's own overlapping runs; the
// unique constraint in NotifyShippedOrders is what guards multiple instances.
Schedule::command('notify:shipped')->everyFifteenMinutes()->withoutOverlapping();

// Restart-recovery sweep — nudges any order that's looked stuck for a while.
Schedule::command('orders:recover')->everyMinute()->withoutOverlapping();
