<?php

use Illuminate\Support\Facades\Schedule;

// Add to the server crontab:  * * * * * cd /path-to-app && php artisan schedule:run >> /dev/null 2>&1
Schedule::command('lms:reminders')->hourly();
Schedule::command('lms:expire-access')->dailyAt('00:30');
Schedule::command('lms:backup')->dailyAt('03:00')->when(fn () => feature('backups'));
Schedule::command('queue:work --stop-when-empty --max-time=50')->everyMinute()->withoutOverlapping();
