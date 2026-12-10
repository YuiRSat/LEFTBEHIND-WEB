<?php

namespace Database\Seeders;

use App\Models\Activity;
use App\Models\Belonging;
use App\Models\Reminder;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class DatabaseSeeder extends Seeder
{
    public function run(?int $userId = null): void
    {
        $items = [
            ['House keys', 'Keys', '🔑', 'Entryway tray', 'present', 'Entryway sensor (demo)'],
            ['Wallet', 'Wallet', '👛', 'Storage box', 'present', 'Storage box sensor (demo)'],
            ['Personal ID', 'ID / Access card', '🪪', 'Storage box', 'present', 'Storage box sensor (demo)'],
            ['Umbrella', 'Umbrella', '☂️', 'Entryway rack', 'missing', 'Entryway sensor (demo)'],
            ['Headphones', 'Electronics', '🎧', 'Storage box', 'present', 'Storage box sensor (demo)'],
            ['Watch', 'Other', '⌚', 'Bedroom table', 'present', 'Entryway sensor (demo)'],
        ];

        $now = now();
        $owner = $userId !== null ? User::find($userId)?->name : null;

        $existing = Belonging::withoutGlobalScopes()
            ->where('user_id', $userId)
            ->get()
            ->keyBy('name');

        $rows = [];
        foreach ($items as [$name, $category, $icon, $location, $status, $sensor]) {
            if (! $existing->has($name)) {
                $rows[] = [
                    'user_id' => $userId,
                    'name' => $name,
                    'category' => $category,
                    'icon' => $icon,
                    'location' => $location,
                    'status' => $status,
                    'sensor' => $sensor,
                    'owner' => $owner,
                    'created_at' => $now,
                    'updated_at' => $now,
                ];

                continue;
            }

            $item = $existing->get($name);
            $changed = false;
            if (! $item->sensor) {
                $item->sensor = $sensor;
                $changed = true;
            }
            if ($item->owner === null && $owner !== null) {
                $item->owner = $owner;
                $changed = true;
            }
            if ($changed) {
                $item->save();
            }
        }

        if ($rows !== []) {
            Belonging::withoutGlobalScopes()->insert($rows);
            $existing = Belonging::withoutGlobalScopes()
                ->where('user_id', $userId)
                ->get()
                ->keyBy('name');
        }

        if ($userId !== null) {
            $walletId = $existing->get('Wallet')?->id;
            DB::table('sensor_devices')->upsert([[
                'user_id' => $userId,
                'device_id' => 'Storage box sensor (demo)',
                'label' => 'Storage box ultrasonic sensor',
                'belonging_id' => $walletId,
                'threshold_cm' => 20,
                'created_at' => $now,
                'updated_at' => $now,
            ]], ['user_id', 'device_id'], ['label', 'belonging_id', 'threshold_cm', 'updated_at']);
        }

        $activities = [
            ['Item returned: House keys', 'Entryway tray'],
            ['Item returned: Wallet and Personal ID', 'Storage box'],
            ['Item marked missing: Umbrella', 'Entryway rack'],
        ];

        $existingMessages = Activity::withoutGlobalScopes()
            ->where('user_id', $userId)
            ->pluck('message')
            ->all();

        $activityRows = [];
        foreach ($activities as [$message, $detail]) {
            if (! in_array($message, $existingMessages, true)) {
                $activityRows[] = [
                    'user_id' => $userId,
                    'message' => $message,
                    'detail' => $detail,
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
            }
        }
        if ($activityRows !== []) {
            Activity::withoutGlobalScopes()->insert($activityRows);
        }

        $userIds = $userId !== null ? [$userId] : User::query()->pluck('id')->all();
        foreach ($userIds as $id) {
            $this->seedReminders($id, $now);
        }
    }

    private function seedReminders(int $userId, $now): void
    {
        $umbrellaId = Belonging::withoutGlobalScopes()
            ->where('user_id', $userId)
            ->where('name', 'Umbrella')
            ->value('id');

        $reminders = [
            ['Don’t leave your umbrella behind.', $umbrellaId, 'One time'],
            ['Your weekday essentials', null, 'Weekdays at 7:30 AM'],
            ['An evening reset', null, 'Every day at 8:00 PM'],
        ];

        $existingNames = Reminder::withoutGlobalScopes()
            ->where('user_id', $userId)
            ->whereIn('name', array_column($reminders, 0))
            ->pluck('name')
            ->all();

        $rows = [];
        foreach ($reminders as [$name, $belongingId, $schedule]) {
            if (! in_array($name, $existingNames, true)) {
                $rows[] = [
                    'user_id' => $userId,
                    'belonging_id' => $belongingId,
                    'name' => $name,
                    'schedule' => $schedule,
                    'notify_household' => true,
                    'enabled' => true,
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
            }
        }

        if ($rows !== []) {
            Reminder::withoutGlobalScopes()->insert($rows);
        }
    }
}
