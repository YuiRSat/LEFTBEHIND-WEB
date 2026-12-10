#include <WiFi.h>
#include <WiFiClientSecure.h>
#include <HTTPClient.h>

// ----- WiFi (Wokwi guest network) -------------------------------------------
const char* WIFI_SSID = "Wokwi-GUEST";
const char* WIFI_PASSWORD = "";

// ----- Supabase -------------------------------------------------------------
// Project URL, e.g. https://abcdefghijklmnop.supabase.co
const char* SUPABASE_URL = "https://YOUR-PROJECT.supabase.co";
// Public key: legacy anon JWT or new sb_publishable_... key.
// Insert-only RLS policy is defined in supabase/schema.sql.
const char* SUPABASE_ANON_KEY = "YOUR-ANON-KEY";
const char* SUPABASE_TABLE = "sensor_scans";

// ----- Optional Laravel webhook ---------------------------------------------
// Leave WEBHOOK_URL empty to post straight to Supabase. For a local prototype
// on the same LAN set it to http://<computer-ip>:8000/api/sensor-scans.
// Wokwi's cloud simulator cannot reach 127.0.0.1, so use a hosted/tunnel URL.
const char* WEBHOOK_URL = "";
// Must match SENSOR_WEBHOOK_TOKEN in .env when that variable is set.
const char* SENSOR_WEBHOOK_TOKEN = "";

// Must match a belonging's "Detection sensor" value in the web app, or leave
// blank to use SUPABASE_SENSOR_FALLBACK_ITEM on the Laravel side.
const char* DEVICE_ID = "Storage box sensor (demo)";

// ----- HC-SR04 --------------------------------------------------------------
const int TRIG_PIN = 5;
const int ECHO_PIN = 18;
const int LED_PIN = 2;

// Anything closer than this is treated as "item present" in the box.
const float PRESENT_THRESHOLD_CM = 20.0;
const unsigned long SCAN_INTERVAL_MS = 5000;
const unsigned long ECHO_TIMEOUT_US = 30000;

float readDistanceCm() {
  digitalWrite(TRIG_PIN, LOW);
  delayMicroseconds(2);
  digitalWrite(TRIG_PIN, HIGH);
  delayMicroseconds(10);
  digitalWrite(TRIG_PIN, LOW);

  unsigned long duration = pulseIn(ECHO_PIN, HIGH, ECHO_TIMEOUT_US);
  if (duration == 0) {
    return -1.0;
  }
  return duration * 0.0343 / 2.0;
}

void connectWiFi() {
  if (WiFi.status() == WL_CONNECTED) {
    return;
  }

  Serial.print("Connecting to ");
  Serial.println(WIFI_SSID);
  WiFi.mode(WIFI_STA);
  WiFi.begin(WIFI_SSID, WIFI_PASSWORD, 6);

  unsigned long start = millis();
  while (WiFi.status() != WL_CONNECTED && millis() - start < 15000) {
    delay(500);
    Serial.print(".");
  }
  Serial.println();

  if (WiFi.status() == WL_CONNECTED) {
    Serial.print("WiFi connected, IP: ");
    Serial.println(WiFi.localIP());
  } else {
    Serial.println("WiFi connection failed; will retry on next scan.");
  }
}

bool postScan(float distanceCm, bool present) {
  if (WiFi.status() != WL_CONNECTED) {
    connectWiFi();
  }
  if (WiFi.status() != WL_CONNECTED) {
    return false;
  }

  bool useWebhook = strlen(WEBHOOK_URL) > 0;
  String endpoint = useWebhook
      ? String(WEBHOOK_URL)
      : String(SUPABASE_URL) + "/rest/v1/" + SUPABASE_TABLE;
  bool plainHttp = endpoint.startsWith("http://");

  // Wokwi's simulator does not ship a clock/cert store for every host, so skip
  // certificate verification here. This is fine for a demo-only key.
  WiFiClientSecure secureClient;
  secureClient.setInsecure();
  WiFiClient plainClient;
  WiFiClient& client = plainHttp
      ? static_cast<WiFiClient&>(plainClient)
      : static_cast<WiFiClient&>(secureClient);

  HTTPClient https;
  if (!https.begin(client, endpoint)) {
    Serial.println("Could not open HTTPS connection.");
    return false;
  }

  https.addHeader("Content-Type", "application/json");
  if (useWebhook) {
    if (strlen(SENSOR_WEBHOOK_TOKEN) > 0) {
      https.addHeader("X-Sensor-Token", SENSOR_WEBHOOK_TOKEN);
    }
  } else {
    https.addHeader("apikey", SUPABASE_ANON_KEY);
    // New sb_publishable_... keys are not JWTs and must not be sent as Bearer.
    if (!String(SUPABASE_ANON_KEY).startsWith("sb_")) {
      https.addHeader("Authorization", String("Bearer ") + SUPABASE_ANON_KEY);
    }
    https.addHeader("Prefer", "return=minimal");
  }

  String payload = "{";
  payload += "\"device_id\":\"" + String(DEVICE_ID) + "\",";
  payload += "\"distance_cm\":" + String(distanceCm, 2) + ",";
  payload += "\"threshold_cm\":" + String(PRESENT_THRESHOLD_CM, 2) + ",";
  payload += "\"present\":" + String(present ? "true" : "false");
  payload += "}";

  int status = https.POST(payload);
  if (status < 0) {
    Serial.print("Upload failed: ");
    Serial.println(https.errorToString(status));
  } else {
    Serial.print(useWebhook ? "Webhook responded " : "Supabase responded ");
    Serial.println(status);
  }

  https.end();
  return status >= 200 && status < 300;
}

void setup() {
  Serial.begin(115200);
  delay(200);

  pinMode(TRIG_PIN, OUTPUT);
  pinMode(ECHO_PIN, INPUT);
  pinMode(LED_PIN, OUTPUT);
  digitalWrite(TRIG_PIN, LOW);
  digitalWrite(LED_PIN, LOW);

  Serial.println();
  Serial.println("LEFTBEHIND ultrasonic scanner");
  connectWiFi();
}

void loop() {
  float distanceCm = readDistanceCm();

  if (distanceCm < 0) {
    Serial.println("No echo from HC-SR04; check TRIG/ECHO wiring.");
    delay(SCAN_INTERVAL_MS);
    return;
  }

  bool present = distanceCm <= PRESENT_THRESHOLD_CM;
  Serial.printf("Scan: %.1f cm (threshold %.1f cm) -> %s\n",
                distanceCm,
                PRESENT_THRESHOLD_CM,
                present ? "PRESENT" : "MISSING");

  digitalWrite(LED_PIN, present ? HIGH : LOW);

  if (postScan(distanceCm, present)) {
    Serial.println(strlen(WEBHOOK_URL) > 0 ? "Scan sent to webhook." : "Scan stored in Supabase.");
  } else {
    Serial.println("Scan could not be stored; retrying next cycle.");
  }

  delay(SCAN_INTERVAL_MS);
}
