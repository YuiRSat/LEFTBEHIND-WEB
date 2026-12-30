# LEFTBEHIND

A belongings reminder refactored from the original single HTML prototype into a Laravel application. It uses Blade templates, PHP controllers, Eloquent models, and Supabase Postgres for app data plus a Supabase sensor bridge for ESP32/Wokwi scans.

## Start on localhost (Windows)

Install PHP 8.3+ with the `pdo_pgsql` extension (and `pdo_sqlite` if you want the optional local SQLite mode) and Composer. From this folder:

```powershell
composer install
Copy-Item .env.example .env
# Fill in the Supabase values in .env (see below), then:
php artisan key:generate
php artisan migrate --seed --force
php artisan serve --host=127.0.0.1 --port=8000
```

Open **http://127.0.0.1:8000** and sign up. Stop the server with Ctrl+C.

## Features

- Overview dashboard, item totals, present/missing alerts, and departure checklist
- Create, edit, remove, search, filter, and cycle status for belongings
- Server-side activity history with CSV export and clear action
- Restore sample belongings or clear belongings and activity
- Household and company workspace settings
- Simulated RFID card approval and lock state (EMP-001, EMP-002, ADMIN-001)
- Responsive burgundy, warm gray, and white interface

Camera, RFID reader, and physical lock hardware remain simulated until connected to real devices. App data is stored in the Supabase Postgres database (or `database/database.sqlite` if you switch `DB_CONNECTION=sqlite`).

## ESP32 + HC-SR04 simulation

The [`wokwi/`](wokwi/README.md) folder contains a Wokwi ESP32 project that reads an HC-SR04 ultrasonic sensor and inserts each scan into Supabase (or posts it to the Laravel webhook). Run [`supabase/schema.sql`](supabase/schema.sql) in your Supabase project first.

### Offline / mock mode (no hosted Supabase needed)

With `SUPABASE_MODE=auto` (default), the app uses **local mock mode** when `SUPABASE_URL` / `SUPABASE_KEY` are empty. Raw scans are stored in the local `local_sensor_scans` table and applied by:

```powershell
php artisan sensor:simulate "Storage box sensor (demo)" --distance=12 --sync
php artisan sensor:sync --mock
```

You can also queue scans through the Settings page (Sensor devices & offline testing) or `POST /api/sensor-scans`, and map a device ID to a belonging per household on that page. `SensorScan` / `SensorDevice` models and migrations keep the raw history and mappings locally.

### Main app database in Supabase Postgres

By default the app's tables (`users`, `belongings`, `activities`, `settings`, `household_members`, `reminders`, `sessions`, `local_sensor_scans`, `sensor_devices`) live in Supabase Postgres. Laravel still handles login/signup, but accounts are stored in Supabase's `public.users` table. The `public.sensor_scans` table created by `supabase/schema.sql` is the remote table written by the ESP32/Wokwi device; Laravel keeps its synced copy in `local_sensor_scans` to avoid name collisions.

1. Enable the PHP PostgreSQL extension (`extension=pgsql` and `extension=pdo_pgsql` in `php.ini`).
2. Open **Connect** in your Supabase dashboard and copy the **Session pooler** connection string (host `aws-REGION.pooler.supabase.com`, port `5432`, user `postgres.YOUR-REF`). You may need to reset/view the database password under **Settings → Database**.
3. Paste it into `.env`:
   ```dotenv
   DB_CONNECTION=pgsql
   DB_URL=postgresql://postgres.YOUR-REF:PASSWORD@aws-REGION.pooler.supabase.com:5432/postgres
   DB_SSLMODE=require
   SESSION_DRIVER=database
   ```
   Alternatively leave `DB_URL` empty and set `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD`.
4. Create the tables:
   ```powershell
   php artisan config:clear
   php artisan migrate --seed --force
   ```

Use the **Session pooler** (port 5432) rather than the transaction pooler for migrations. To go back to local SQLite, set `DB_CONNECTION=sqlite`, remove `DB_URL`, and run `php artisan migrate --seed`.

### Live Supabase sensor bridge

#### Where to get the Project URL and keys

1. Sign in at <https://supabase.com> and open your project.
2. Click **Connect** (top bar) or go to **Settings → API Keys**. The **Project URL** looks like `https://YOUR-PROJECT.supabase.co`.
3. Copy the **server-side** key for `SUPABASE_KEY`:
   - New projects: on the **Publishable and secret API keys** tab, reveal and copy the **secret** key (`sb_secret_...`).
   - Older projects: on the **Legacy API keys** tab, reveal and copy the **`service_role`** key (a long `eyJ...` JWT). If your project shows a **Create new API keys** button, you can create the new publishable/secret pair alongside the legacy keys.
4. For the ESP32/Wokwi sketch, copy the **publishable** key (`sb_publishable_...`) or the legacy **`anon`** key instead. Never put the secret/`service_role` key on the device.

Then copy the Supabase values from `.env.example` into `.env` and set:

```dotenv
SUPABASE_MODE=live
SUPABASE_URL=https://YOUR-PROJECT.supabase.co
SUPABASE_KEY=YOUR-SECRET-OR-SERVICE-ROLE-KEY
SENSOR_WEBHOOK_TOKEN=change-me
```

Legacy JWT keys are sent with `Authorization: Bearer …`; new `sb_secret_…` / `sb_publishable_…` keys are sent with `apikey` only. Then run:

```powershell
php artisan sensor:sync
```

Each scan is stored locally (with its remote id) before updating belonging status and activity history. Device → belonging mappings in `sensor_devices` take priority, then exact sensor-label matching, then `SUPABASE_SENSOR_FALLBACK_ITEM`.

Webhook endpoint (device / Wokwi can push directly, no polling):

```text
POST /api/sensor-scans   (JSON: device_id, distance_cm, threshold_cm?, present?)
GET  /api/sensor-status  (latest scan per device)
```

Send `X-Sensor-Token` (or `Authorization: Bearer <token>`) when `SENSOR_WEBHOOK_TOKEN` is set.

`php artisan sensor:sync --loop` keeps polling; `php artisan schedule:work` runs it every minute.

### Tests

```powershell
.\vendor\bin\phpunit
```

Tests run against in-memory SQLite (`phpunit.xml` blanks `DB_URL`), so they never touch your Supabase data. Requires `composer install` first (there is no `vendor/` in the repo).
