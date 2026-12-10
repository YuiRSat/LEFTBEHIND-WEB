<?php

namespace App\Console\Commands;

use App\Services\SensorSyncService;
use Illuminate\Console\Command;

class SensorSimulate extends Command
{
    protected $signature = 'sensor:simulate
        {device? : Device id / belonging sensor label}
        {--distance=12 : Measured distance in centimetres}
        {--threshold=20 : Presence threshold in centimetres}
        {--present= : true/false; derived from distance when omitted}
        {--sync : Apply the scan immediately instead of waiting for sensor:sync}';

    protected $description = 'Insert a local mock HC-SR04 scan into sensor_scans for offline testing.';

    public function handle(SensorSyncService $sync): int
    {
        $device = $this->argument('device') ?: (string) config('services.supabase.demo_device', 'Storage box sensor (demo)');
        $distance = (float) $this->option('distance');
        $threshold = (float) $this->option('threshold');
        $presentOption = $this->option('present');
        $present = $presentOption === null || $presentOption === ''
            ? $distance <= $threshold
            : filter_var($presentOption, FILTER_VALIDATE_BOOLEAN);

        $scan = $sync->ingest([
            'device_id' => $device,
            'distance_cm' => $distance,
            'threshold_cm' => $threshold,
            'present' => $present,
        ], SensorSyncService::SOURCE_MOCK);

        $this->info(sprintf(
            'Scan #%d recorded: %s · %.1f cm → %s',
            $scan->id,
            $scan->device_id,
            $scan->distance_cm,
            $scan->present ? 'PRESENT' : 'MISSING',
        ));

        if ($this->option('sync')) {
            $changed = $sync->apply($scan);
            $this->info($changed === []
                ? 'No item status changed.'
                : 'Updated: '.implode(', ', $changed));
        } else {
            $this->line('Run "php artisan sensor:sync" (or sensor:sync --mock) to apply queued local scans.');
        }

        return self::SUCCESS;
    }
}
