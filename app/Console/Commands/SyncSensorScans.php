<?php

namespace App\Console\Commands;

use App\Services\SensorSyncService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;
use RuntimeException;

class SyncSensorScans extends Command
{
    protected $signature = 'sensor:sync
        {--dry-run : Show what would change without saving anything}
        {--since= : Start from this scan id instead of the last synced id}
        {--mock : Force local/mock mode even when Supabase is configured}
        {--loop : Keep polling every SUPABASE_POLL_SECONDS seconds}';

    protected $description = 'Pull HC-SR04 scan readings from Supabase (or the local mock table) and apply them to belongings.';

    public function handle(SensorSyncService $sync): int
    {
        do {
            try {
                $this->syncOnce($sync);
            } catch (RuntimeException $exception) {
                $this->error($exception->getMessage());
            }

            if ($this->option('loop')) {
                sleep(max(1, (int) config('services.supabase.poll_seconds', 5)));
            }
        } while ($this->option('loop'));

        return self::SUCCESS;
    }

    private function syncOnce(SensorSyncService $sync): void
    {
        $dryRun = (bool) $this->option('dry-run');
        $mock = $this->option('mock') || $sync->isMock();

        if ($mock) {
            $result = $sync->syncLocal($dryRun);
            $this->info('Mock mode: processed '.$result['scans'].' local scan(s), updated '.count($result['updated']).' item(s).');
        } else {
            $lastId = (int) ($this->option('since') ?? Cache::get('sensor_scans:last_id', 0));
            $result = $sync->syncFromSupabase($lastId, $dryRun);
            $this->info('Live mode: processed '.$result['scans'].' scan(s), updated '.count($result['updated']).' item(s). Last id: '.$result['last_id']);
        }

        foreach ($result['updated'] as $name) {
            $this->line('  · '.$name.($dryRun ? ' (dry run)' : ''));
        }

        foreach ($result['warnings'] as $warning) {
            $this->warn($warning);
        }
    }
}
