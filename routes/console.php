<?php

use App\Services\SensorSyncService;
use Illuminate\Support\Facades\Schedule;

Schedule::command('sensor:sync')
    ->everyMinute()
    ->withoutOverlapping()
    ->when(fn () => app(SensorSyncService::class)->isMock() || (filled(config('services.supabase.url')) && filled(config('services.supabase.key'))));
