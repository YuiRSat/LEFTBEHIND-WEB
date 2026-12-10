<?php

namespace Tests\Feature;

use App\Models\Belonging;
use App\Models\SensorDevice;
use App\Models\SensorScan;
use App\Models\User;
use App\Services\SensorSyncService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request as ClientRequest;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class SensorSyncTest extends TestCase
{
    use RefreshDatabase;

    private function user(string $email = 'owner@example.com'): User
    {
        return User::create([
            'name' => 'Alex Reyes',
            'email' => $email,
            'password' => 'password123',
        ]);
    }

    private function belonging(User $user, array $overrides = []): Belonging
    {
        return Belonging::withoutGlobalScopes()->create($overrides + [
            'user_id' => $user->id,
            'name' => 'Wallet',
            'category' => 'Wallet',
            'status' => 'present',
            'sensor' => 'Storage box sensor (demo)',
        ]);
    }

    public function test_webhook_stores_raw_scan_locally_and_applies_status(): void
    {
        $user = $this->user();
        $item = $this->belonging($user);

        $response = $this->postJson('/api/sensor-scans', [
            'device_id' => 'Storage box sensor (demo)',
            'distance_cm' => 42.5,
            'threshold_cm' => 20,
        ]);

        $response->assertCreated()
            ->assertJsonPath('status', 'missing')
            ->assertJsonPath('changed', ['Wallet']);

        $this->assertDatabaseHas('local_sensor_scans', [
            'device_id' => 'Storage box sensor (demo)',
            'source' => 'webhook',
            'present' => 0,
        ]);
        $this->assertSame('missing', Belonging::withoutGlobalScopes()->find($item->id)->status);
        $this->assertNotNull(SensorScan::first()->processed_at);
        $this->assertDatabaseHas('activities', ['user_id' => $user->id, 'message' => 'Sensor lost: Wallet']);
    }

    public function test_webhook_token_is_enforced_when_configured(): void
    {
        config()->set('services.supabase.webhook_token', 'super-secret');
        $user = $this->user();
        $this->belonging($user);

        $payload = ['device_id' => 'Storage box sensor (demo)', 'distance_cm' => 10];

        $this->postJson('/api/sensor-scans', $payload)->assertUnauthorized();
        $this->postJson('/api/sensor-scans', $payload, ['X-Sensor-Token' => 'wrong'])->assertUnauthorized();
        $this->postJson('/api/sensor-scans', $payload, ['X-Sensor-Token' => 'super-secret'])->assertCreated();
    }

    public function test_mock_mode_processes_queued_local_scans(): void
    {
        config()->set('services.supabase.mode', 'mock');
        $user = $this->user();
        $item = $this->belonging($user, ['status' => 'present']);

        $scan = SensorScan::create([
            'device_id' => 'Storage box sensor (demo)',
            'distance_cm' => 35,
            'threshold_cm' => 20,
            'present' => false,
            'source' => 'mock',
        ]);

        $this->artisan('sensor:sync')->assertExitCode(0);

        $this->assertSame('missing', Belonging::withoutGlobalScopes()->find($item->id)->status);
        $this->assertNotNull($scan->fresh()->processed_at);
        $this->assertSame($user->id, $scan->fresh()->user_id);
    }

    public function test_simulate_command_queues_and_applies_scan(): void
    {
        config()->set('services.supabase.mode', 'mock');
        $user = $this->user();
        $item = $this->belonging($user, ['status' => 'present']);

        $this->artisan('sensor:simulate', [
            'device' => 'Storage box sensor (demo)',
            '--distance' => 45,
            '--sync' => true,
        ])->assertExitCode(0);

        $this->assertSame('missing', Belonging::withoutGlobalScopes()->find($item->id)->status);
        $this->assertDatabaseHas('local_sensor_scans', ['source' => 'mock', 'present' => 0]);
    }

    public function test_per_device_mapping_updates_only_the_mapped_belonging(): void
    {
        $alex = $this->user('alex@example.com');
        $jamie = $this->user('jamie@example.com');
        $alexWallet = $this->belonging($alex, ['name' => 'Wallet']);
        $alexKeys = $this->belonging($alex, ['name' => 'Keys']);
        $jamieWallet = $this->belonging($jamie, ['name' => 'Wallet']);

        SensorDevice::withoutGlobalScopes()->create([
            'user_id' => $alex->id,
            'device_id' => 'Storage box sensor (demo)',
            'belonging_id' => $alexWallet->id,
        ]);

        $this->postJson('/api/sensor-scans', [
            'device_id' => 'Storage box sensor (demo)',
            'distance_cm' => 40,
        ])->assertCreated()->assertJsonPath('changed', ['Wallet']);

        $this->assertSame('missing', Belonging::withoutGlobalScopes()->find($alexWallet->id)->status);
        $this->assertSame('present', Belonging::withoutGlobalScopes()->find($alexKeys->id)->status);
        $this->assertSame('present', Belonging::withoutGlobalScopes()->find($jamieWallet->id)->status);
    }

    public function test_live_sync_uses_bearer_header_only_for_legacy_keys(): void
    {
        config()->set('services.supabase.mode', 'live');
        config()->set('services.supabase.url', 'https://demo.supabase.co');
        config()->set('services.supabase.key', 'sb_secret_newkey');
        Cache::flush();

        $seen = [];
        Http::fake(function (ClientRequest $request) use (&$seen) {
            $seen[] = $request;
            if ($request->hasHeader('Authorization')) {
                return Http::response([], 200);
            }

            return Http::response([[
                'id' => 7,
                'device_id' => 'Storage box sensor (demo)',
                'distance_cm' => 12,
                'threshold_cm' => 20,
                'present' => true,
                'created_at' => now()->toIso8601String(),
            ]], 200);
        });

        $this->artisan('sensor:sync')->assertExitCode(0);

        $this->assertCount(1, $seen);
        $this->assertSame('sb_secret_newkey', $seen[0]->header('apikey')[0]);
        $this->assertFalse($seen[0]->hasHeader('Authorization'));
        $this->assertDatabaseHas('local_sensor_scans', [
            'source' => 'supabase',
            'remote_id' => '7',
            'device_id' => 'Storage box sensor (demo)',
        ]);
    }

    public function test_legacy_key_includes_authorization_header(): void
    {
        $sync = app(SensorSyncService::class);

        $legacy = $sync->supabaseHeaders('eyJhbGciOiJIUzI1NiJ9.legacy');
        $new = $sync->supabaseHeaders('sb_publishable_abc');

        $this->assertSame('Bearer eyJhbGciOiJIUzI1NiJ9.legacy', $legacy['Authorization']);
        $this->assertArrayNotHasKey('Authorization', $new);
        $this->assertSame('sb_publishable_abc', $new['apikey']);
    }

    public function test_live_mode_requires_url_and_key(): void
    {
        config()->set('services.supabase.mode', 'live');
        config()->set('services.supabase.url', '');
        config()->set('services.supabase.key', '');

        $this->artisan('sensor:sync')
            ->expectsOutputToContain('Set SUPABASE_URL and SUPABASE_KEY')
            ->assertExitCode(0);
    }

    public function test_mapping_and_simulation_routes_work_for_authenticated_user(): void
    {
        config()->set('services.supabase.mode', 'mock');
        $user = $this->user();
        $item = $this->belonging($user, ['status' => 'present']);

        $this->actingAs($user)->post('/sensors/map', [
            'device_id' => 'Storage box sensor (demo)',
            'label' => 'Storage box',
            'belonging_id' => $item->id,
        ])->assertRedirect();

        $this->assertDatabaseHas('sensor_devices', [
            'user_id' => $user->id,
            'device_id' => 'Storage box sensor (demo)',
            'belonging_id' => $item->id,
        ]);

        $this->actingAs($user)->post('/sensors/simulate', [
            'belonging_id' => $item->id,
            'present' => 0,
        ])->assertRedirect();

        $this->assertSame('missing', Belonging::withoutGlobalScopes()->find($item->id)->status);
        $this->assertDatabaseHas('activities', ['user_id' => $user->id, 'message' => 'Simulated sensor scan: Wallet']);
    }
}
