<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Delete Sanctum tokens that expired more than 24 hours ago (personal_access_tokens only).
// Requires the scheduler: `php artisan schedule:work` locally, or a cron / Task Scheduler entry
// running `php artisan schedule:run` every minute in production.
Schedule::command('sanctum:prune-expired --hours=24')->daily();
