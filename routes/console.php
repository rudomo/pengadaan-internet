<?php

use Illuminate\Support\Facades\Schedule;

// Shared hosting has no queue daemon: the cron entry drains the mail queue every minute.
Schedule::command('queue:work --stop-when-empty --tries=3')->everyMinute()->withoutOverlapping(5);
