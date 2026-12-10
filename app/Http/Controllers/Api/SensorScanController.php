<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\SensorScan;
use App\Services\SensorSyncService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SensorScanController extends Controller
{
    public function store(Request $request, SensorSyncService $sync): JsonResponse
    {
        if (! $this->authorized($request)) {
            return response()->json(['message' => 'Invalid sensor token.'], 401);
        }

        $data = $request->validate([
            'device_id' => ['required', 'string', 'max:120'],
            'distance_cm' => ['required', 'numeric', 'min:0', 'max:1000'],
            'threshold_cm' => ['nullable', 'numeric', 'min:0', 'max:1000'],
            'present' => ['nullable', 'boolean'],
            'created_at' => ['nullable', 'date'],
        ]);

        $scan = $sync->ingest([
            'device_id' => $data['device_id'],
            'distance_cm' => $data['distance_cm'],
            'threshold_cm' => $data['threshold_cm'] ?? null,
            'present' => array_key_exists('present', $data) ? $data['present'] : null,
            'scanned_at' => $data['created_at'] ?? null,
        ], SensorSyncService::SOURCE_WEBHOOK);

        $changed = $sync->apply($scan);

        return response()->json([
            'id' => $scan->id,
            'device_id' => $scan->device_id,
            'present' => $scan->present,
            'status' => $scan->present ? 'present' : 'missing',
            'changed' => $changed,
        ], 201);
    }

    public function status(Request $request, SensorSyncService $sync): JsonResponse
    {
        if (! $this->authorized($request)) {
            return response()->json(['message' => 'Invalid sensor token.'], 401);
        }

        $latest = SensorScan::query()->orderByDesc('id')->get()->unique('device_id')->values();

        return response()->json([
            'mode' => $sync->mode(),
            'devices' => $latest->map(fn (SensorScan $scan) => [
                'device_id' => $scan->device_id,
                'distance_cm' => $scan->distance_cm,
                'threshold_cm' => $scan->threshold_cm,
                'present' => $scan->present,
                'source' => $scan->source,
                'scanned_at' => $scan->scanned_at?->toIso8601String(),
            ])->all(),
        ]);
    }

    private function authorized(Request $request): bool
    {
        $token = (string) config('services.supabase.webhook_token');

        if ($token === '') {
            return true;
        }

        $provided = (string) ($request->header('X-Sensor-Token') ?: $request->bearerToken() ?: '');

        return $provided !== '' && hash_equals($token, $provided);
    }
}
