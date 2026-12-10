<?php

namespace Tests\Feature;

use App\Models\Activity;
use App\Models\Belonging;
use App\Models\HouseholdMember;
use App\Models\Reminder;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BackendFunctionalityTest extends TestCase
{
    use RefreshDatabase;

    private function user(string $name = 'Alex Reyes', string $email = 'alex@example.com'): User
    {
        return User::create([
            'name' => $name,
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
            'icon' => '👛',
            'location' => 'Storage box',
            'status' => 'present',
            'owner' => $user->name,
            'sensor' => 'Storage box sensor (demo)',
        ]);
    }

    public function test_guest_is_redirected_from_authenticated_routes(): void
    {
        $this->get('/')->assertRedirect('/login');
        $this->post('/items', ['name' => 'Wallet', 'category' => 'Wallet'])->assertRedirect('/login');
    }

    public function test_signup_creates_user_seeds_demo_data_and_logs_in(): void
    {
        $response = $this->post('/signup', [
            'name' => 'Alex Reyes',
            'email' => 'Alex@Example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ]);

        $response->assertRedirect(route('dashboard'));
        $this->assertAuthenticated();

        $user = User::where('email', 'alex@example.com')->firstOrFail();
        $this->assertSame(6, Belonging::withoutGlobalScopes()->where('user_id', $user->id)->count());
        $this->assertDatabaseHas('settings', ['user_id' => $user->id, 'key' => 'display_name', 'value' => 'Alex Reyes']);
    }

    public function test_signup_validates_duplicate_email_and_password_confirmation(): void
    {
        $this->user('Alex', 'alex@example.com');

        $this->post('/signup', [
            'name' => 'Alex',
            'email' => 'alex@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ])->assertSessionHasErrors('email');

        $this->post('/signup', [
            'name' => 'Alex',
            'email' => 'new@example.com',
            'password' => 'password123',
            'password_confirmation' => 'different',
        ])->assertSessionHasErrors('password');
    }

    public function test_user_can_login_and_logout(): void
    {
        $user = $this->user();

        $this->post('/login', [
            'email' => $user->email,
            'password' => 'password123',
        ])->assertRedirect(route('dashboard'));
        $this->assertAuthenticatedAs($user);

        $this->post('/logout')->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_login_rejects_invalid_credentials(): void
    {
        $user = $this->user();

        $this->post('/login', [
            'email' => $user->email,
            'password' => 'wrong-password',
        ])->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_dashboard_shows_only_owned_items_and_supports_search_and_status_filter(): void
    {
        $alex = $this->user('Alex', 'alex@example.com');
        $jamie = $this->user('Jamie', 'jamie@example.com');
        $this->belonging($alex, ['name' => 'Alex Wallet', 'status' => 'present']);
        $this->belonging($alex, ['name' => 'Alex Umbrella', 'category' => 'Umbrella', 'status' => 'missing']);
        $this->belonging($jamie, ['name' => 'Jamie Secret Wallet']);

        $response = $this->actingAs($alex)->get('/')->assertOk()
            ->assertSee('Alex Wallet')
            ->assertSee('Alex Umbrella')
            ->assertDontSee('Jamie Secret Wallet');
        $this->assertEqualsCanonicalizing(
            ['Alex Wallet', 'Alex Umbrella'],
            $response->viewData('items')->pluck('name')->all(),
        );

        $search = $this->actingAs($alex)->get('/?q=Wallet')->assertOk();
        $this->assertSame(['Alex Wallet'], $search->viewData('items')->pluck('name')->all());

        $missing = $this->actingAs($alex)->get('/?status=missing')->assertOk();
        $this->assertSame(['Alex Umbrella'], $missing->viewData('items')->pluck('name')->all());
    }

    public function test_item_can_be_created_with_defaults_and_activity_logged(): void
    {
        $user = $this->user();

        $this->actingAs($user)->from('/')->post('/items', [
            'name' => 'House keys',
            'category' => 'Keys',
        ])->assertRedirect('/');

        $this->assertDatabaseHas('belongings', [
            'user_id' => $user->id,
            'name' => 'House keys',
            'category' => 'Keys',
            'icon' => '🔑',
            'status' => 'present',
            'owner' => $user->name,
            'location' => 'Entryway',
            'sensor' => 'Entryway sensor (demo)',
        ]);
        $this->assertDatabaseHas('activities', ['user_id' => $user->id, 'message' => 'Added item: House keys']);
    }

    public function test_item_creation_requires_name_and_category(): void
    {
        $user = $this->user();

        $this->actingAs($user)->post('/items', [])->assertSessionHasErrors(['name', 'category']);
    }

    public function test_item_can_be_updated_and_deleted(): void
    {
        $user = $this->user();
        $item = $this->belonging($user);

        $this->actingAs($user)->from('/')->put("/items/{$item->id}", [
            'name' => 'Leather wallet',
            'category' => 'Wallet',
            'location' => 'Drawer',
            'status' => 'missing',
        ])->assertRedirect('/');

        $fresh = Belonging::withoutGlobalScopes()->findOrFail($item->id);
        $this->assertSame('Leather wallet', $fresh->name);
        $this->assertSame('missing', $fresh->status);
        $this->assertDatabaseHas('activities', ['message' => 'Updated item: Leather wallet']);

        $this->actingAs($user)->delete("/items/{$item->id}")->assertRedirect();
        $this->assertDatabaseMissing('belongings', ['id' => $item->id]);
        $this->assertDatabaseHas('activities', ['message' => 'Deleted item: Leather wallet']);
    }

    public function test_users_cannot_modify_another_users_item(): void
    {
        $alex = $this->user('Alex', 'alex@example.com');
        $jamie = $this->user('Jamie', 'jamie@example.com');
        $item = $this->belonging($alex);

        $this->actingAs($jamie)->put("/items/{$item->id}", [
            'name' => 'Hacked',
            'category' => 'Wallet',
        ])->assertNotFound();

        $this->actingAs($jamie)->delete("/items/{$item->id}")->assertNotFound();
        $this->actingAs($jamie)->patch("/items/{$item->id}/status")->assertNotFound();

        $this->assertDatabaseHas('belongings', ['id' => $item->id, 'name' => 'Wallet']);
    }

    public function test_status_cycles_present_to_missing_to_removed_to_present(): void
    {
        $user = $this->user();
        $item = $this->belonging($user, ['status' => 'present']);

        $this->actingAs($user)->patch("/items/{$item->id}/status")->assertRedirect();
        $this->assertSame('missing', $item->fresh()->status);

        $this->actingAs($user)->patch("/items/{$item->id}/status")->assertRedirect();
        $this->assertSame('removed', $item->fresh()->status);

        $this->actingAs($user)->patch("/items/{$item->id}/status")->assertRedirect();
        $this->assertSame('present', $item->fresh()->status);

        $this->assertDatabaseHas('activities', ['message' => 'Wallet marked present']);
    }

    public function test_departure_check_reports_missing_items_and_logs_all_present(): void
    {
        $user = $this->user();
        $item = $this->belonging($user, ['status' => 'present']);

        $this->actingAs($user)->from('/')->post('/departure-check')
            ->assertRedirect('/')
            ->assertSessionHas('success', 'All registered belongings are marked present.');

        $item->update(['status' => 'missing']);

        $this->actingAs($user)->from('/')->post('/departure-check')
            ->assertRedirect('/')
            ->assertSessionHas('warning', 'Check before leaving: Wallet');
        $this->assertDatabaseHas('activities', ['message' => 'Departure alert: 1 item(s) need attention']);
    }

    public function test_settings_can_be_saved_and_read_back(): void
    {
        $user = $this->user();

        $this->actingAs($user)->post('/settings', [
            'display_name' => 'Reyes Home',
            'workspace_mode' => 'company',
            'storage_name' => 'Front cabinet',
        ])->assertRedirect();

        $this->assertDatabaseHas('settings', ['user_id' => $user->id, 'key' => 'display_name', 'value' => 'Reyes Home']);
        $this->assertDatabaseHas('settings', ['user_id' => $user->id, 'key' => 'workspace_mode', 'value' => 'company']);
        $this->assertDatabaseHas('settings', ['user_id' => $user->id, 'key' => 'storage_name', 'value' => 'Front cabinet']);
        $this->assertDatabaseHas('activities', ['message' => 'Workspace settings updated']);

        $this->actingAs($user)->post('/settings', [
            'display_name' => '',
            'workspace_mode' => 'invalid',
            'storage_name' => '',
        ])->assertSessionHasErrors(['display_name', 'workspace_mode', 'storage_name']);
    }

    public function test_household_member_invitation_acceptance_access_toggle_and_removal(): void
    {
        $user = $this->user();
        $this->belonging($user, ['owner' => 'Jamie Doe']);

        $this->actingAs($user)->post('/members', [
            'email' => 'jamie.doe@example.com',
            'relationship' => 'Member',
        ])->assertRedirect();

        $member = HouseholdMember::withoutGlobalScopes()->where('email', 'jamie.doe@example.com')->firstOrFail();
        $this->assertSame('Jamie Doe', $member->name);
        $this->assertSame('pending', $member->status);
        $this->assertFalse($member->box_access);

        $this->actingAs($user)->patch("/members/{$member->id}/access")->assertSessionHas('warning');
        $this->assertFalse($member->fresh()->box_access);

        $this->actingAs($user)->post("/members/{$member->id}/accept")->assertRedirect();
        $this->assertSame('active', $member->fresh()->status);
        $this->assertTrue($member->fresh()->box_access);

        $this->actingAs($user)->patch("/members/{$member->id}/access")->assertSessionHas('success');
        $this->assertFalse($member->fresh()->box_access);

        $this->actingAs($user)->delete("/members/{$member->id}")->assertRedirect();
        $this->assertDatabaseMissing('household_members', ['id' => $member->id]);
        $this->assertDatabaseHas('belongings', ['user_id' => $user->id, 'owner' => $user->name]);
    }

    public function test_member_invitation_requires_valid_email_and_relationship(): void
    {
        $user = $this->user();

        $this->actingAs($user)->post('/members', [
            'email' => 'not-an-email',
            'relationship' => 'Stranger',
        ])->assertSessionHasErrors(['email', 'relationship']);
    }

    public function test_reminder_lifecycle_toggle_send_and_delivery(): void
    {
        $user = $this->user();
        $item = $this->belonging($user);

        $this->actingAs($user)->post('/reminders', [
            'name' => 'Bring wallet',
            'belonging_id' => $item->id,
            'schedule' => 'One time',
            'notify_household' => true,
        ])->assertRedirect();

        $reminder = Reminder::withoutGlobalScopes()->where('name', 'Bring wallet')->firstOrFail();
        $this->assertTrue($reminder->enabled);
        $this->assertSame($item->id, $reminder->belonging_id);
        $this->assertDatabaseHas('activities', ['message' => 'Created reminder: Bring wallet']);

        $this->actingAs($user)->post("/reminders/{$reminder->id}/send")->assertSessionHas('success');
        $this->assertDatabaseHas('activities', ['message' => 'Reminder sent: Bring wallet']);

        $this->actingAs($user)->patch("/reminders/{$reminder->id}/toggle")->assertRedirect();
        $this->assertFalse($reminder->fresh()->enabled);

        $this->actingAs($user)->post("/reminders/{$reminder->id}/send")->assertSessionHas('warning');

        $this->actingAs($user)->post('/reminders/delivery')->assertRedirect();
        $this->assertDatabaseHas('settings', ['user_id' => $user->id, 'key' => 'reminders_enabled', 'value' => '0']);
    }

    public function test_reminder_validates_schedule_and_belonging(): void
    {
        $user = $this->user();

        $this->actingAs($user)->post('/reminders', [
            'name' => 'Bad',
            'belonging_id' => 999,
            'schedule' => 'Never',
        ])->assertSessionHasErrors('schedule');

        $this->actingAs($user)->post('/reminders', [
            'name' => 'Bad item',
            'belonging_id' => 999,
            'schedule' => 'One time',
        ])->assertNotFound();
    }

    public function test_rfid_scan_approves_known_cards_and_denies_unknown_cards(): void
    {
        $user = $this->user();

        $this->actingAs($user)->post('/access/scan', ['card_id' => 'emp-001'])->assertRedirect();
        $this->assertDatabaseHas('settings', ['user_id' => $user->id, 'key' => 'storage_unlocked', 'value' => '1']);
        $this->assertDatabaseHas('activities', ['message' => 'RFID access approved: EMP-001']);

        $this->actingAs($user)->post('/access/scan', ['card_id' => 'NOPE-999'])->assertRedirect();
        $this->assertDatabaseHas('settings', ['user_id' => $user->id, 'key' => 'storage_unlocked', 'value' => '0']);
        $this->assertDatabaseHas('activities', ['message' => 'RFID access denied: NOPE-999']);

        $this->actingAs($user)->post('/access/scan', ['card_id' => 'ADMIN-001'])->assertRedirect();
        $this->actingAs($user)->post('/access/lock')->assertRedirect();
        $this->assertDatabaseHas('settings', ['user_id' => $user->id, 'key' => 'storage_unlocked', 'value' => '0']);
        $this->assertDatabaseHas('activities', ['message' => 'Storage manually locked']);
    }

    public function test_activity_can_be_exported_as_csv_and_cleared(): void
    {
        $user = $this->user();
        Activity::withoutGlobalScopes()->create([
            'user_id' => $user->id,
            'message' => 'Item returned: Wallet',
            'detail' => 'Storage box',
        ]);

        $response = $this->actingAs($user)->get('/activity/export');
        $response->assertOk()->assertHeader('content-type', 'text/csv; charset=UTF-8');

        $csv = $response->streamedContent();
        $this->assertStringContainsString('Event,Details,Time', $csv);
        $this->assertStringContainsString('"Item returned: Wallet"', $csv);

        $this->actingAs($user)->delete('/activity')->assertRedirect();
        $this->assertSame(0, Activity::withoutGlobalScopes()->where('user_id', $user->id)->count());
    }

    public function test_access_history_can_be_exported_as_csv(): void
    {
        $user = $this->user();
        Activity::withoutGlobalScopes()->create([
            'user_id' => $user->id,
            'message' => 'RFID access approved: EMP-001',
        ]);

        $response = $this->actingAs($user)->get('/access/export');
        $response->assertOk();

        $csv = $response->streamedContent();
        $this->assertStringContainsString('Access log', $csv);
        $this->assertStringContainsString('Household member', $csv);
        $this->assertStringContainsString('RFID access approved: EMP-001', $csv);
        $this->assertStringContainsString('In the box', $csv);
    }

    public function test_clear_data_removes_owned_data_only(): void
    {
        $alex = $this->user('Alex', 'alex@example.com');
        $jamie = $this->user('Jamie', 'jamie@example.com');
        $this->belonging($alex);
        $this->belonging($jamie);
        Reminder::withoutGlobalScopes()->create([
            'user_id' => $alex->id,
            'name' => 'Alex reminder',
            'schedule' => 'One time',
        ]);

        $this->actingAs($alex)->delete('/data')->assertRedirect();

        $this->assertSame(0, Belonging::withoutGlobalScopes()->where('user_id', $alex->id)->count());
        $this->assertSame(0, Reminder::withoutGlobalScopes()->where('user_id', $alex->id)->count());
        $this->assertSame(1, Belonging::withoutGlobalScopes()->where('user_id', $jamie->id)->count());
    }

    public function test_reset_demo_restores_sample_belongings(): void
    {
        $user = $this->user();

        $this->actingAs($user)->post('/data/reset')->assertRedirect();

        $this->assertSame(6, Belonging::withoutGlobalScopes()->where('user_id', $user->id)->count());
        $this->assertDatabaseHas('activities', ['user_id' => $user->id, 'message' => 'Sample belongings restored']);
    }

    public function test_settings_are_isolated_per_user(): void
    {
        $alex = $this->user('Alex', 'alex@example.com');
        $jamie = $this->user('Jamie', 'jamie@example.com');

        Setting::withoutGlobalScopes()->create(['user_id' => $alex->id, 'key' => 'display_name', 'value' => 'Alex Home']);
        Setting::withoutGlobalScopes()->create(['user_id' => $jamie->id, 'key' => 'display_name', 'value' => 'Jamie Home']);

        $this->actingAs($alex)->get('/?page=settings')->assertOk()->assertSee('Alex Home')->assertDontSee('Jamie Home');
    }
}
