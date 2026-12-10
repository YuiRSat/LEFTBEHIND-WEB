<?php

return [

    'supabase' => [
        'url' => env('SUPABASE_URL'),
        'key' => env('SUPABASE_KEY') ?: env('SUPABASE_SERVICE_KEY'),
        'table' => env('SUPABASE_SENSOR_TABLE', 'sensor_scans'),
        'fallback_item' => env('SUPABASE_SENSOR_FALLBACK_ITEM'),
        'poll_seconds' => (int) env('SUPABASE_POLL_SECONDS', 5),
        'mode' => env('SUPABASE_MODE', 'auto'),
        'webhook_token' => env('SENSOR_WEBHOOK_TOKEN', ''),
        'demo_device' => env('SUPABASE_DEMO_DEVICE', 'Storage box sensor (demo)'),
        'default_threshold_cm' => (float) env('SUPABASE_THRESHOLD_CM', 20),
    ],

];
