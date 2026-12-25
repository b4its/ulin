<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Demo Mode & Operational Seeding
    |--------------------------------------------------------------------------
    | Demo quick-login accounts and automatic dummy operational seeding are
    | strictly separated from production. Set ULIN_DEMO_MODE=true only in
    | local or dedicated demo environments.
    */
    'demo_mode' => filter_var(env('ULIN_DEMO_MODE', env('APP_ENV', 'local') !== 'production'), FILTER_VALIDATE_BOOLEAN),

    'auto_seed' => filter_var(env('ULIN_AUTO_SEED', env('APP_ENV', 'local') !== 'production'), FILTER_VALIDATE_BOOLEAN),

    'role_cards_access_code' => (string) env('ULIN_ROLE_CARDS_ACCESS_CODE', 'AxisOryphemKeren12'),

    /*
    |--------------------------------------------------------------------------
    | Institutional Defaults
    |--------------------------------------------------------------------------
    */
    'timezone' => env('ULIN_TIMEZONE', 'Asia/Jakarta'),

    'auto_close_hours' => (int) env('ULIN_AUTO_CLOSE_HOURS', 48),

    'auto_close_enabled' => filter_var(env('ULIN_AUTO_CLOSE_ENABLED', true), FILTER_VALIDATE_BOOLEAN),

    /*
    |--------------------------------------------------------------------------
    | Private Storage Disk & Directory
    |--------------------------------------------------------------------------
    */
    'storage_disk' => env('ULIN_STORAGE_DISK', 'local'),

    'storage_prefix' => 'ulin',
];
