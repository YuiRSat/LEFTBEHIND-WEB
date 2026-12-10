# ESP32 + HC-SR04 Wokwi simulation

This folder contains the Wokwi project for the LEFTBEHIND web app. The ESP32
measures the distance to the nearest object with an HC-SR04 ultrasonic sensor
and inserts each reading into Supabase through the REST API.

## 1. Create the Supabase table

1. Create a project at <https://supabase.com>.
2. Open **SQL Editor**, paste [`../supabase/schema.sql`](../supabase/schema.sql),
   and run it.
3. Copy the **Project URL** and the **public key** from **Settings → API Keys**:
   either the legacy `anon` JWT (Legacy API keys tab) or the new
   `sb_publishable_...` key (Publishable and secret API keys tab). New
   `sb_publishable_...` keys are not JWTs, so the sketch omits the
   `Authorization: Bearer` header for them automatically.

## 2. Run it on Wokwi (web)

1. Open <https://wokwi.com/projects/new/esp32>.
2. Replace the `diagram.json` tab with [`diagram.json`](diagram.json).
3. Replace the `sketch.ino` tab with [`sketch.ino`](sketch.ino).
4. Edit the constants near the top of the sketch:

   ```cpp
   const char* SUPABASE_URL = "https://YOUR-PROJECT.supabase.co";
   const char* SUPABASE_ANON_KEY = "YOUR-ANON-KEY";
   const char* DEVICE_ID = "Storage box sensor (demo)";
   const float PRESENT_THRESHOLD_CM = 20.0;
   ```

5. Click the green **Play** button. Open the serial monitor and click the
   HC-SR04 in the diagram to move the object closer or further away.

Wiring used by `diagram.json`:

| HC-SR04 | ESP32 |
| ------- | ----- |
| VCC     | VIN   |
| TRIG    | GPIO5 |
| ECHO    | GPIO18|
| GND     | GND   |

The green LED on GPIO2 is on while the item is detected as present.

`DEVICE_ID` must match the **Detection sensor** value of a belonging in the web
app (for example `Storage box sensor (demo)`). If no belonging matches, the
Laravel bridge can fall back to `SUPABASE_SENSOR_FALLBACK_ITEM`.

## 3. Bridge scans into the Laravel web app

Add these values to `.env`:

```dotenv
SUPABASE_MODE=live
SUPABASE_URL=https://YOUR-PROJECT.supabase.co
SUPABASE_KEY=YOUR-SERVICE-ROLE-OR-SB_SECRET-KEY
SUPABASE_SENSOR_FALLBACK_ITEM=Wallet
```

New `sb_secret_...` keys are sent with the `apikey` header only; legacy JWT keys
also get `Authorization: Bearer ...`.

### Alternative: post to the Laravel webhook

If the board can reach your server (LAN IP or tunnel; Wokwi cloud cannot reach
`127.0.0.1`), set `WEBHOOK_URL` in the sketch to
`http://<computer-ip>:8000/api/sensor-scans` and `SENSOR_WEBHOOK_TOKEN` to the
same value as in `.env`. Leave `WEBHOOK_URL` empty to post directly to Supabase.

### Offline testing without Supabase or Wokwi

```powershell
php artisan sensor:simulate "Storage box sensor (demo)" --distance=12 --sync
php artisan sensor:sync --mock
```

You can also manage device-to-belonging mappings and run simulated scans from
**Settings → Sensor devices & offline testing**.

`SUPABASE_KEY` must be the **service_role** key: it stays on the server, is
never flashed to the ESP32, and is allowed to read scans past RLS. The ESP32
only gets the public anon key.

Then either poll on demand:

```powershell
php artisan sensor:sync
```

or keep it running / schedule it:

```powershell
php artisan sensor:sync --loop
php artisan schedule:work
```

Each new scan sets the matched belongings to `present` (distance at or below
the threshold) or `missing`, and writes an entry to the activity log. Use
`--dry-run` to preview, or `--since=0` to replay from the beginning.
