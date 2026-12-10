<?php

use Illuminate\Support\Facades\Schedule;

// cPanel cron (every minute):  php /home/USER/path/artisan schedule:run >> /dev/null 2>&1
Schedule::command('queue:work --stop-when-empty --tries=1 --max-time=50')->everyMinute()->withoutOverlapping(5);
Schedule::command('school:birthday-wishes')->dailyAt('09:00')->withoutOverlapping();
Schedule::command('school:daily')->dailyAt('00:30')->withoutOverlapping();
