<?php

namespace App\Http\Controllers;

use App\Models\Activity;
use App\Models\Belonging;
use App\Models\HouseholdMember;
use App\Models\Reminder;
use App\Models\SensorDevice;
use App\Models\SensorScan;
use App\Services\SensorSyncService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(Request $request): View
    {
        $requestedPage = $request->query('page', 'dashboard');
        $items = Belonging::query()
            ->when($request->filled('q'), fn ($query) => $query->where(function ($query) use ($request) {
                $term = '%'.$request->string('q')->trim().'%';
                $query->where('name', 'like', $term)->orWhere('category', 'like', $term)->orWhere('location', 'like', $term);
            }))
            ->when($request->filled('status') && $request->status !== 'all', function ($query) use ($request) {
                if ($request->status === 'present') $query->where('status', 'present');
                elseif ($request->status === 'away') $query->where('status', '!=', 'present');
                else $query->where('status', $request->status);
            })
            ->when($request->query('sort') === 'name', fn ($query) => $query->orderBy('name'), fn ($query) => $query->latest('updated_at'))
            ->get();

        $allReminders = Reminder::with('belonging')->latest()->get();
        $activeReminders = $allReminders->where('enabled', true);
        $attentionReminders = $activeReminders->filter(fn ($reminder) => $reminder->belonging && $reminder->belonging->status !== 'present');
        $filter = $request->query('filter', 'all');
        $reminders = match ($filter) {
            'scheduled' => $activeReminders->reject(fn ($reminder) => $reminder->belonging && $reminder->belonging->status !== 'present'),
            'attention' => $attentionReminders,
            default => $allReminders,
        };
        if ($request->filled('q')) {
            $needle = mb_strtolower((string) $request->query('q'));
            $reminders = $reminders->filter(fn ($reminder) => str_contains(mb_strtolower($reminder->name), $needle)
                || str_contains(mb_strtolower((string) $reminder->belonging?->name), $needle));
        }

        $allAccessEvents = Activity::where(function ($query) {
            $query->where('message', 'like', '%RFID%')
                ->orWhere('message', 'like', '%Storage manually locked%')
                ->orWhere('message', 'like', 'Item returned:%')
                ->orWhere('message', 'like', 'Item marked missing:%')
                ->orWhere('message', 'like', '%marked present%')
                ->orWhere('message', 'like', '%marked removed%');
        })->latest()->take(100)->get();
        $accessesToday = $allAccessEvents->filter(fn ($event) => $event->created_at?->isToday());
        $latestAccess = $allAccessEvents->first();
        $accessEvents = $allAccessEvents;
        if ($request->query('access_date') === 'today') {
            $accessEvents = $accessEvents->filter(fn ($event) => $event->created_at?->isToday());
        }
        if ($request->query('access_event') === 'in_box') {
            $accessEvents = $accessEvents->reject(fn ($event) => preg_match('/missing|removed|denied/i', $event->message));
        } elseif ($request->query('access_event') === 'away') {
            $accessEvents = $accessEvents->filter(fn ($event) => preg_match('/missing|removed|denied/i', $event->message));
        }
        if ($request->filled('q')) {
            $needle = mb_strtolower((string) $request->query('q'));
            $accessEvents = $accessEvents->filter(fn ($event) => str_contains(mb_strtolower($event->message), $needle)
                || str_contains(mb_strtolower((string) $event->detail), $needle));
        }
        if ($request->filled('member') && $request->query('member') !== 'all') {
            $accessEvents = $request->query('member') === auth()->user()->name ? $accessEvents : collect();
        }

        $allHouseholdMembers = HouseholdMember::orderBy('name')->get();
        $householdMembers = $request->query('member_filter') === 'invitations'
            ? $allHouseholdMembers->where('status', 'pending')
            : $allHouseholdMembers;
        if ($request->filled('q') && $request->query('page') === 'members') {
            $needle = mb_strtolower((string) $request->query('q'));
            $householdMembers = $householdMembers->filter(fn ($member) => str_contains(mb_strtolower($member->name), $needle)
                || str_contains(mb_strtolower((string) $member->email), $needle));
        }

        return view('dashboard', [
            'items' => $items,
            'allItems' => Belonging::latest('updated_at')->get(),
            'activities' => Activity::latest()->take(100)->get(),
            'accessEvents' => $accessEvents,
            'accessesToday' => $accessesToday,
            'latestAccess' => $latestAccess,
            'householdMembers' => $householdMembers,
            'allHouseholdMembers' => $allHouseholdMembers,
            'reminders' => $reminders,
            'activeReminderCount' => $activeReminders->count(),
            'attentionReminderCount' => $attentionReminders->count(),
            'scheduledReminderCount' => $activeReminders->count() - $attentionReminders->count(),
            'reminderDeliveryEnabled' => get_setting('reminders_enabled', '1') === '1',
            'settings' => [
                'name' => get_setting('display_name', 'Household'),
                'mode' => get_setting('workspace_mode', 'household'),
                'storage' => get_setting('storage_name', 'Main entrance storage'),
            ],
            'unlocked' => get_setting('storage_unlocked', '0') === '1',
            'sensorDevices' => SensorDevice::with('belonging')->orderBy('device_id')->get(),
            'sensorMode' => app(SensorSyncService::class)->mode(),
            'recentSensorScans' => SensorScan::query()
                ->where(fn ($query) => $query->where('user_id', auth()->id())->orWhereNull('user_id'))
                ->latest('id')->take(6)->get(),
            'active' => $requestedPage,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validatedItem($request);
        $data['icon'] = ($data['icon'] ?? null) ?: $this->iconFor($data['category']);
        $data['status'] = ($data['status'] ?? null) ?: 'present';
        $data['owner'] = ($data['owner'] ?? null) ?: $request->user()->name;
        $data['sensor'] = ($data['sensor'] ?? null) ?: 'Entryway sensor (demo)';
        $data['location'] = ($data['location'] ?? null) ?: get_setting('storage_name', 'Entryway');
        $item = Belonging::create($data + ['user_id' => $request->user()->id]);
        $this->log('Added item: '.$item->name);
        return back()->with('success', 'Item added.');
    }

    public function update(Request $request, Belonging $item): RedirectResponse
    {
        $item->update($this->validatedItem($request));
        $this->log('Updated item: '.$item->name);
        return back()->with('success', 'Item updated.');
    }

    public function destroy(Belonging $item): RedirectResponse
    {
        $name = $item->name;
        $item->delete();
        $this->log('Deleted item: '.$name);
        return back()->with('success', 'Item deleted.');
    }

    public function storeMember(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'email' => ['required', 'email', 'max:255'],
            'relationship' => ['required', 'in:Member,Child,Other'],
        ]);

        $name = collect(explode('@', $data['email'])[0])
            ->flatMap(fn ($part) => preg_split('/[._+-]+/', $part))
            ->filter()->map(fn ($part) => ucfirst($part))->implode(' ');

        $member = HouseholdMember::create([
            'user_id' => $request->user()->id,
            'name' => $name ?: $data['email'],
            'email' => strtolower($data['email']),
            'relationship' => $data['relationship'],
            'status' => 'pending',
            'box_access' => false,
        ]);
        $this->log('Household invitation created: '.$member->email);

        return back()->with('success', 'Invitation saved locally. Email delivery is not configured.');
    }

    public function destroyMember(HouseholdMember $member): RedirectResponse
    {
        $name = $member->name;
        $member->delete();
        Belonging::where('owner', $name)->update(['owner' => auth()->user()->name]);
        $this->log('Removed household member: '.$name);

        return back()->with('success', $name.' was removed from your household.');
    }

    public function toggleMemberAccess(HouseholdMember $member): RedirectResponse
    {
        if ($member->status !== 'active') {
            return back()->with('warning', 'This invitation must be accepted before box access can be changed.');
        }

        $member->box_access = ! $member->box_access;
        $member->save();

        return back()->with('success', $member->box_access ? 'Box access authorized.' : 'Box access revoked.');
    }

    public function acceptMemberInvitation(HouseholdMember $member): RedirectResponse
    {
        $member->status = 'active';
        $member->box_access = true;
        $member->save();
        $this->log('Household invitation accepted: '.$member->name);

        return back()->with('success', $member->name.' is now authorized for box access.');
    }

    public function storeReminder(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'belonging_id' => ['nullable', 'integer'],
            'schedule' => ['required', 'in:One time,Weekdays at 7:30 AM,Every day at 8:00 PM'],
        ]);

        if (! empty($data['belonging_id'])) {
            Belonging::findOrFail($data['belonging_id']);
        }

        $reminder = Reminder::create($data + [
            'user_id' => $request->user()->id,
            'notify_household' => $request->boolean('notify_household', true),
            'enabled' => true,
        ]);

        $this->log('Created reminder: '.$reminder->name, $reminder->belonging?->name);

        return back()->with('success', 'Reminder created.');
    }

    public function toggleReminder(Reminder $reminder): RedirectResponse
    {
        $reminder->enabled = ! $reminder->enabled;
        $reminder->save();

        return back()->with('success', $reminder->enabled ? 'Reminder enabled.' : 'Reminder paused.');
    }

    public function sendReminder(Reminder $reminder): RedirectResponse
    {
        if (! get_setting('reminders_enabled', '1') || ! $reminder->enabled) {
            return back()->with('warning', 'Turn on this reminder and in-app delivery before sending.');
        }

        $this->log('Reminder sent: '.$reminder->name, $reminder->belonging?->name);

        return back()->with('success', 'In-app reminder sent.');
    }

    public function toggleReminderDelivery(): RedirectResponse
    {
        $enabled = get_setting('reminders_enabled', '1') !== '1';
        put_setting('reminders_enabled', $enabled ? '1' : '0');

        return back()->with('success', $enabled ? 'In-app reminder delivery enabled.' : 'In-app reminder delivery paused.');
    }

    public function cycleStatus(Belonging $item): RedirectResponse
    {
        $item->status = ['present' => 'missing', 'missing' => 'removed', 'removed' => 'present'][$item->status] ?? 'present';
        $item->save();
        $this->log($item->name.' marked '.$item->status);
        return back()->with('success', 'Status changed to '.$item->status.'.');
    }

    public function departureCheck(): RedirectResponse
    {
        $missing = Belonging::where('status', '!=', 'present')->get();
        if ($missing->isEmpty()) {
            $this->log('Departure check completed: all items present');
            return back()->with('success', 'All registered belongings are marked present.');
        }
        $names = $missing->pluck('name')->implode(', ');
        $this->log('Departure alert: '.$missing->count().' item(s) need attention', $names);
        return back()->with('warning', 'Check before leaving: '.$names);
    }

    public function saveSettings(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'display_name' => ['required', 'string', 'max:80'],
            'workspace_mode' => ['required', 'in:household,company'],
            'storage_name' => ['required', 'string', 'max:100'],
        ]);
        foreach ($data as $key => $value) put_setting($key, $value);
        $this->log('Workspace settings updated');
        return back()->with('success', 'Settings saved.');
    }

    public function scan(Request $request): RedirectResponse
    {
        $data = $request->validate(['card_id' => ['required', 'string', 'max:40']]);
        $id = strtoupper(trim($data['card_id']));
        $allowed = ['EMP-001', 'EMP-002', 'ADMIN-001'];
        $ok = in_array($id, $allowed, true);
        $this->log('RFID access '.($ok ? 'approved' : 'denied').': '.$id);
        put_setting('storage_unlocked', $ok ? '1' : '0');
        return back()->with('access_result', ['ok' => $ok, 'id' => $id]);
    }

    public function lock(): RedirectResponse
    {
        $this->log('Storage manually locked');
        put_setting('storage_unlocked', '0');
        return back()->with('success', 'Storage locked.');
    }

    public function clearActivity(): RedirectResponse
    {
        Activity::query()->delete();
        return back()->with('success', 'Activity history cleared.');
    }

    public function resetDemo(): RedirectResponse
    {
        Activity::query()->delete();
        Belonging::query()->delete();
        Reminder::query()->delete();
        SensorDevice::query()->delete();
        SensorScan::where('user_id', auth()->id())->delete();
        app(DatabaseSeeder::class)->run(auth()->id());
        $this->log('Sample belongings restored');
        return back()->with('success', 'Sample belongings restored.');
    }

    public function clearData(): RedirectResponse
    {
        Belonging::query()->delete();
        Activity::query()->delete();
        Reminder::query()->delete();
        SensorDevice::query()->delete();
        SensorScan::where('user_id', auth()->id())->delete();
        return back()->with('success', 'All belongings and activity were cleared.');
    }

    public function storeSensorDevice(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'device_id' => ['required', 'string', 'max:120'],
            'label' => ['nullable', 'string', 'max:120'],
            'belonging_id' => ['nullable', 'integer'],
            'threshold_cm' => ['nullable', 'numeric', 'min:1', 'max:500'],
        ]);

        if (! empty($data['belonging_id'])) {
            Belonging::findOrFail($data['belonging_id']);
        }

        $mapping = SensorDevice::updateOrCreate(
            ['user_id' => $request->user()->id, 'device_id' => trim($data['device_id'])],
            [
                'label' => ($data['label'] ?? null) ?: null,
                'belonging_id' => ($data['belonging_id'] ?? null) ?: null,
                'threshold_cm' => $data['threshold_cm'] ?? null,
            ],
        );
        $this->log('Sensor mapping saved: '.$mapping->device_id, $mapping->belonging?->name);

        return back()->with('success', 'Sensor mapping saved.');
    }

    public function destroySensorDevice(SensorDevice $sensorDevice): RedirectResponse
    {
        $device = $sensorDevice->device_id;
        $sensorDevice->delete();
        $this->log('Sensor mapping removed: '.$device);

        return back()->with('success', 'Sensor mapping removed.');
    }

    public function simulateSensor(Request $request, SensorSyncService $sync): RedirectResponse
    {
        $data = $request->validate([
            'belonging_id' => ['required', 'integer'],
            'present' => ['required', 'boolean'],
            'distance_cm' => ['nullable', 'numeric', 'min:0', 'max:1000'],
        ]);

        $item = Belonging::findOrFail($data['belonging_id']);
        $threshold = (float) config('services.supabase.default_threshold_cm', 20);
        $present = (bool) $data['present'];
        $distance = $data['distance_cm'] ?? ($present ? max(1, $threshold - 5) : $threshold + 15);
        $mapping = SensorDevice::where('belonging_id', $item->id)->first();
        $device = $item->sensor ?: ($mapping?->device_id ?: (string) config('services.supabase.demo_device', 'Storage box sensor (demo)'));

        $scan = $sync->ingest([
            'user_id' => $request->user()->id,
            'device_id' => $device,
            'distance_cm' => $distance,
            'threshold_cm' => $threshold,
            'present' => $present,
        ], SensorSyncService::SOURCE_MOCK);
        $changed = $sync->apply($scan, false, collect([$item]));

        $this->log(
            'Simulated sensor scan: '.$item->name,
            sprintf('%s · %.1f cm → %s', $device, (float) $distance, $present ? 'present' : 'missing'),
        );

        return back()->with('success', $changed === []
            ? 'Scan recorded; '.$item->name.' is already '.($present ? 'in the box' : 'not in the box').'.'
            : 'Simulated scan updated: '.implode(', ', $changed).'.');
    }

    public function exportActivity()
    {
        return response()->streamDownload(function () {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['Event', 'Details', 'Time']);
            Activity::oldest()->cursor()->each(fn ($event) => fputcsv($out, [$event->message, $event->detail, $event->created_at]));
            fclose($out);
        }, 'leftbehind-activity.csv', ['Content-Type' => 'text/csv']);
    }

    public function exportAccessHistory()
    {
        return response()->streamDownload(function () {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['Access log', 'Household member', 'Details', 'Time', 'Status']);
            Activity::where(function ($query) {
                $query->where('message', 'like', '%RFID%')
                    ->orWhere('message', 'like', '%Storage manually locked%')
                    ->orWhere('message', 'like', 'Item returned:%')
                    ->orWhere('message', 'like', 'Item marked missing:%')
                    ->orWhere('message', 'like', '%marked present%')
                    ->orWhere('message', 'like', '%marked removed%');
            })->oldest()->cursor()->each(function ($event) use ($out) {
                $away = preg_match('/missing|removed|denied/i', $event->message);
                fputcsv($out, ['Box accessed', auth()->user()->name, $event->message.($event->detail ? ' · '.$event->detail : ''), $event->created_at, $away ? 'Not in the box' : 'In the box']);
            });
            fclose($out);
        }, 'leftbehind-access-history.csv', ['Content-Type' => 'text/csv']);
    }

    private function validatedItem(Request $request): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'category' => ['required', 'string', 'max:80'],
            'icon' => ['nullable', 'string', 'max:16'],
            'location' => ['nullable', 'string', 'max:120'],
            'status' => ['nullable', 'in:present,missing,removed'],
            'owner' => ['nullable', 'string', 'max:80'],
            'sensor' => ['nullable', 'string', 'max:100'],
        ]);
    }

    private function iconFor(string $category): string
    {
        return match (strtolower($category)) {
            'keys', 'keys & access' => '🔑',
            'wallet', 'personal essentials' => '👛',
            'id / access card', 'id card' => '🪪',
            'umbrella', 'daily carry' => '☂️',
            'electronics' => '🎧',
            'accessories' => '⌚',
            'bag' => '🎒',
            'documents' => '📄',
            default => '📦',
        };
    }

    private function log(string $message, ?string $detail = null): void
    {
        Activity::create(['user_id' => auth()->id(), 'message' => $message, 'detail' => $detail]);
        Activity::whereNotIn('id', Activity::latest()->take(150)->select('id'))->delete();
    }
}
