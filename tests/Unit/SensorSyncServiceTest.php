<?php

namespace Tests\Unit;

use App\Services\SensorSyncService;
use Tests\TestCase;

class SensorSyncServiceTest extends TestCase
{
    public function test_mode_defaults_to_mock_without_supabase_credentials(): void
    {
        config()->set('services.supabase.mode', 'auto');
        config()->set('services.supabase.url', '');
        config()->set('services.supabase.key', '');

        $this->assertTrue(app(SensorSyncService::class)->isMock());
    }

    public function test_mode_auto_uses_live_when_credentials_are_present(): void
    {
        config()->set('services.supabase.mode', 'auto');
        config()->set('services.supabase.url', 'https://example.supabase.co');
        config()->set('services.supabase.key', 'key');

        $this->assertFalse(app(SensorSyncService::class)->isMock());
    }

    public function test_headers_follow_key_generation_rules(): void
    {
        $service = app(SensorSyncService::class);

        $this->assertArrayHasKey('Authorization', $service->supabaseHeaders('eyJhbGciOiJIUzI1NiJ9.payload.sig'));
        $this->assertArrayNotHasKey('Authorization', $service->supabaseHeaders('sb_secret_value'));
        $this->assertArrayNotHasKey('Authorization', $service->supabaseHeaders('sb_publishable_value'));
    }
}
