<?php

namespace App\Services;

use App\Models\Activity;
use App\Models\Belonging;
use App\Models\SensorDevice;
use App\Models\SensorScan;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class SensorSyncService
{
    public const SOURCE_SUPABASE = 'supabase';
    public const SOURCE_WEBHOOK = 'webhook';
    public const SOURCE_MOCK = 'mock';

    public function mode(): string
    {
        $configured = strtolower((string) config('services.supabase.mode', 'auto'));

        if (in_array($configured, ['mock', 'local', 'offline'], true)) {
            return 'mock';
        }

        if ($configured === 'live') {
            return 'live';
        }

        return filled(config('services.supabase.url')) && filled(config('services.supabase.key'))
            ? 'live'
            : 'mock';
    }

    public function isMock(): bool
    {
        return $this->mode() === 'mock';
    }

    public function supabaseHeaders(string $key): array
    {
        $headers = [
            'apikey' => $key,
            'Accept' => 'application/json',
        ];

        // New Supabase keys (sb_publishable_… / sb_secret_…) are not JWTs and
        // must not be sent as a Bearer token. Legacy keys still require it.
        if (! preg_match('/^sb_(publishable|secret)_/i', $key)) {
            $headers['Authorization'] = 'Bearer '.$key;
        }

        return $headers;
    }

    public function ingest(array $attributes, string $source = self::SOURCE_WEBHOOK, ?string $remoteId = null): SensorScan
    {
        $deviceId = trim((string) ($attributes['device_id'] ?? ''));
        $distance = isset($attributes['distance_cm']) ? (float) $attributes['distance_cm'] : null;
        $threshold = (float) ($attributes['threshold_cm'] ?? config('services.supabase.default_threshold_cm', 20));
        $present = array_key_exists('present', $attributes) && $attributes['present'] !== null
            ? filter_var($attributes['present'], FILTER_VALIDATE_BOOLEAN)
            : ($distance !== null && $distance <= $threshold);

        $values = [
            'user_id' => $attributes['user_id'] ?? null,
            'device_id' => $deviceId,
            'distance_cm' => $distance,
            'threshold_cm' => $threshold,
            'present' => $present,
            'source' => $source,
            'remote_id' => $remoteId,
            'scanned_at' => $attributes['scanned_at'] ?? now(),
        ];

        if ($remoteId !== null) {
            $existing = SensorScan::where('source', $source)->where('remote_id', $remoteId)->first();
            if ($existing) {
                if ($values['user_id'] === null) {
                    unset($values['user_id']);
                }
                $existing->fill($values)->save();

                return $existing;
            }

            return SensorScan::create($values);
        }

        return SensorScan::create($values);
    }

    public function apply(SensorScan $scan, bool $dryRun = false, ?Collection $items = null): array
    {
        $items ??= $this->resolveItems($scan);
        $status = $scan->present ? 'present' : 'missing';
        $threshold = $scan->threshold_cm;
        $changed = [];

        if ($items->isEmpty()) {
            if (! $dryRun) {
                $scan->forceFill(['processed_at' => now()])->save();
            }

            return $changed;
        }

        if (! $dryRun && $scan->user_id === null) {
            $scan->user_id = $items->first()->user_id;
        }

        foreach ($items as $item) {
            if ($item->status === $status) {
                continue;
            }

            $previous = $item->status;
            $changed[] = $item->name;

            if ($dryRun) {
                continue;
            }

            $item->status = $status;
            $item->save();

            Activity::withoutGlobalScopes()->create([
                'user_id' => $item->user_id,
                'message' => ($scan->present ? 'Sensor detected: ' : 'Sensor lost: ').$item->name,
                'detail' => sprintf(
                    '%s · %.1f cm (threshold %.1f cm) · was %s',
                    $scan->device_id ?: 'HC-SR04',
                    (float) $scan->distance_cm,
                    (float) $threshold,
                    $previous,
                ),
            ]);
        }

        if (! $dryRun) {
            $scan->save();
            $scan->forceFill(['processed_at' => now()])->save();
        }

        return $changed;
    }

    public function resolveItems(SensorScan $scan): Collection
    {
        $device = trim((string) $scan->device_id);
        $items = collect();

        if ($device !== '') {
            $mappings = SensorDevice::withoutGlobalScopes()
                ->whereRaw('lower(device_id) = ?', [mb_strtolower($device)])
                ->get();

            foreach ($mappings as $mapping) {
                if ($mapping->belonging_id) {
                    $item = Belonging::withoutGlobalScopes()->find($mapping->belonging_id);
                    if ($item) {
                        $items->push($item);
                    }

                    continue;
                }

                $items = $items->merge(
                    Belonging::withoutGlobalScopes()
                        ->where('user_id', $mapping->user_id)
                        ->whereRaw('lower(sensor) = ?', [mb_strtolower($device)])
                        ->get()
                );
            }
        }

        // Legacy match by exact sensor label when no explicit device mapping exists.
        if ($items->isEmpty() && $device !== '') {
            $items = Belonging::withoutGlobalScopes()
                ->whereRaw('lower(sensor) = ?', [mb_strtolower($device)])
                ->get();
        }

        if ($items->isEmpty()) {
            $fallback = config('services.supabase.fallback_item');
            if ($fallback) {
                $items = Belonging::withoutGlobalScopes()->where('name', $fallback)->get();
            }
        }

        return $items->unique('id')->values();
    }

    public function syncFromSupabase(int $lastId, bool $dryRun = false): array
    {
        $url = rtrim((string) config('services.supabase.url'), '/');
        $key = (string) config('services.supabase.key');
        $table = (string) config('services.supabase.table', 'sensor_scans');

        if ($url === '' || $key === '') {
            throw new RuntimeException('Set SUPABASE_URL and SUPABASE_KEY in .env, or use SUPABASE_MODE=mock for offline testing.');
        }

        $response = Http::withHeaders($this->supabaseHeaders($key))
            ->timeout(10)
            ->get($url.'/rest/v1/'.$table, [
                'select' => 'id,device_id,distance_cm,threshold_cm,present,created_at',
                'id' => 'gt.'.$lastId,
                'order' => 'id.asc',
                'limit' => 200,
            ]);

        if ($response->failed()) {
            throw new RuntimeException('Supabase request failed: '.$response->status().' '.$response->body());
        }

        $scans = $response->json();

        if (! is_array($scans) || $scans === []) {
            return ['scans' => 0, 'updated' => [], 'last_id' => $lastId, 'warnings' => []];
        }

        $updated = [];
        $warnings = [];

        foreach ($scans as $scan) {
            $remoteId = (string) ($scan['id'] ?? '');
            if ($remoteId === '') {
                continue;
            }

            $lastId = max($lastId, (int) $remoteId);
            $attributes = [
                'device_id' => $scan['device_id'] ?? '',
                'distance_cm' => $scan['distance_cm'] ?? null,
                'threshold_cm' => $scan['threshold_cm'] ?? null,
                'present' => array_key_exists('present', $scan) ? $scan['present'] : null,
                'scanned_at' => $scan['created_at'] ?? null,
            ];

            if ($dryRun) {
                $local = new SensorScan($attributes + ['source' => self::SOURCE_SUPABASE, 'remote_id' => $remoteId]);
            } else {
                $local = $this->ingest($attributes, self::SOURCE_SUPABASE, $remoteId);
                if ($local->processed_at !== null) {
                    continue;
                }
            }

            if ($this->resolveItems($local)->isEmpty()) {
                $warnings[] = 'No belongings matched sensor "'.($scan['device_id'] ?? '').'".';
            }

            foreach ($this->apply($local, $dryRun) as $name) {
                $updated[] = $name;
            }
        }

        if (! $dryRun) {
            Cache::forever('sensor_scans:last_id', $lastId);
        }

        return ['scans' => count($scans), 'updated' => $updated, 'last_id' => $lastId, 'warnings' => array_values(array_unique($warnings))];
    }

    public function syncLocal(bool $dryRun = false): array
    {
        $scans = SensorScan::query()
            ->where('source', '!=', self::SOURCE_SUPABASE)
            ->whereNull('processed_at')
            ->orderBy('id')
            ->limit(200)
            ->get();

        $updated = [];
        $warnings = [];

        foreach ($scans as $scan) {
            $changed = $this->apply($scan, $dryRun);
            foreach ($changed as $name) {
                $updated[] = $name;
            }

            if ($changed === [] && $this->resolveItems($scan)->isEmpty()) {
                $warnings[] = 'No belongings matched sensor "'.$scan->device_id.'".';
            }
        }

        return ['scans' => $scans->count(), 'updated' => $updated, 'last_id' => null, 'warnings' => array_values(array_unique($warnings))];
    }
}
