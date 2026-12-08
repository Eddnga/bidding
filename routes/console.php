<?php

use Illuminate\Support\Facades\Schedule;

// Closes expired redemption periods every morning, even if nobody opens the app.
// Needs the server cron: * * * * * cd /path/to/app && php artisan schedule:run >> /dev/null 2>&1
Schedule::command('icon:tick')->dailyAt('00:05');
