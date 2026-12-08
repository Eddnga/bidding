<?php

// Only the settings Icon needs to differ from Laravel's defaults.
// Every other app setting falls back to the framework's default config.

return [

    'name' => env('APP_NAME', 'Icon Case System'),

    // Statutory deadlines are counted in days, so the app must run on Kenyan time.
    'timezone' => env('APP_TIMEZONE', 'Africa/Nairobi'),

    'locale' => env('APP_LOCALE', 'en'),

];
