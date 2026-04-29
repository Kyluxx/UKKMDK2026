# 🅿️ Smart Parking Pro

> Sistem parkir berbasis IoT yang dibuat untuk UKK RPL 2025/2026.
> ESP32 + RFID + MQTT + PHP + MySQL. End-to-end, dari gerbang sampai dashboard.

---

## 🧱 Isi Sistem

```
ESP32 scan RFID → kirim ke MQTT → PHP listener menerima
→ simpan ke MySQL → tampil di dashboard → petugas klik approve
→ MQTT kirim OPEN ke servo → gerbang terbuka → selesai.
```

**Teknologi:**

* **Device** — ESP32, MFRC522 (x2), Servo (x2), OLED SSD1306
* **Backend** — PHP 8+ native MVC (tanpa framework), MySQL
* **Realtime** — AJAX polling setiap 3 detik
* **MQTT** — broker.hivemq.com (gratis, tanpa setup)
* **UI** — Tailwind CSS via CDN

---

## ⚡ Cara Cepat Mulai

### 1. Database

```bash
mysql -u root -p < database/schema.sql
```

### 2. Config

Edit `config/config.php`:

```php
define('DB_PASS',      '');       // password MySQL kamu
define('PARKING_NAME', 'ukk');    // harus sama dengan firmware ESP32
define('BASE_URL',     '/parking-pro/public');
```

### 3. Web Server

Masukkan folder ke `htdocs/`:

```
C:\xampp\htdocs\parking-pro\
```

Buka: **http://localhost/parking-pro/public/**

### 4. MQTT Listener

Buka **terminal terpisah**, dan biarkan tetap jalan:

```bash
php mqtt/listener.php
```

### 5. ESP32

Edit `firmware/smart_parking.ino`:

```cpp
const char* WIFI_SSID     = "wifi_kamu";
const char* WIFI_PASSWORD = "password_kamu";
const char* NAMA          = "ukk";   // harus sama dengan PARKING_NAME
```

Upload lewat Arduino IDE.

---

## 🔑 Login Default

| Username  | Password   | Role    |
| --------- | ---------- | ------- |
| `admin`   | `password` | Admin   |
| `petugas` | `password` | Petugas |

> Ganti ini setelah login pertama. Serius.

---

## 📡 Topik MQTT

Semua topik pakai format `parking/{nama}/...`

| Topik                     | Arah        | Fungsi                  |
| ------------------------- | ----------- | ----------------------- |
| `parking/ukk/entry/rfid`  | ESP32 → PHP | Scan kartu masuk        |
| `parking/ukk/exit/rfid`   | ESP32 → PHP | Scan kartu keluar       |
| `parking/ukk/entry/servo` | PHP → ESP32 | Buka gerbang masuk      |
| `parking/ukk/exit/servo`  | PHP → ESP32 | Buka gerbang keluar     |
| `parking/ukk/lcd`         | PHP → ESP32 | Tampilkan pesan ke OLED |

---

## 🧪 Testing Tanpa ESP32

Gunakan **MQTTX** (https://mqttx.app) — connect ke `broker.hivemq.com:1883`

```
# Simulasi scan masuk
Topic:   parking/ukk/entry/rfid
Payload: A1B2C3D4

# Simulasi scan keluar (setelah 1-2 menit)
Topic:   parking/ukk/exit/rfid
Payload: A1B2C3D4

# Buka gerbang manual
Topic:   parking/ukk/exit/servo
Payload: OPEN
```

Subscribe ke `parking/ukk/#` untuk lihat semua traffic.

---

## 🗂️ Struktur Project

```
parking-pro/
├── config/          ← semua konstanta (DB, MQTT, path)
├── core/            ← Database, Auth, MQTT, BaseController
├── app/
│   ├── models/      ← hanya SQL di sini
│   ├── controllers/ ← hanya logic di sini
│   └── views/       ← hanya HTML di sini
├── public/
│   ├── index.php    ← front controller / router
│   └── api/         ← endpoint AJAX
├── mqtt/
│   └── listener.php ← dijalankan terpisah di terminal
├── database/
│   └── schema.sql
└── vendor/
    └── phpMQTT.php
```

---

## 🔌 Wiring (ESP32)

| ESP32  | RFID Masuk | RFID Keluar | Servo Masuk | Servo Keluar | OLED |
| ------ | ---------- | ----------- | ----------- | ------------ | ---- |
| 5V     | VCC        | VCC         | VCC         | VCC          | —    |
| 3.3V   | —          | —           | —           | —            | VCC  |
| GND    | GND        | GND         | GND         | GND          | GND  |
| GPIO18 | SCK        | SCK         | —           | —            | —    |
| GPIO23 | MOSI       | MOSI        | —           | —            | —    |
| GPIO19 | MISO       | MISO        | —           | —            | —    |
| GPIO27 | RST        | —           | —           | —            | —    |
| GPIO5  | SDA        | —           | —           | —            | —    |
| GPIO17 | —          | RST         | —           | —            | —    |
| GPIO15 | —          | SDA         | —           | —            | —    |
| GPIO32 | —          | —           | DATA        | —            | —    |
| GPIO33 | —          | —           | —           | DATA         | —    |
| GPIO21 | —          | —           | —           | —            | SDA  |
| GPIO22 | —          | —           | —           | —            | SCL  |

---

## 📦 Library Arduino

Install lewat **Tools → Manage Libraries**:

* `PubSubClient` — Nick O'Leary
* `MFRC522` — GithubCommunity
* `ESP32Servo` — Kevin Harrington
* `Adafruit SSD1306` — Adafruit
* `Adafruit GFX` — Adafruit

---

## 🐛 Masalah Umum

| Masalah                     | Solusi                                                       |
| --------------------------- | ------------------------------------------------------------ |
| Durasi jadi negatif         | Timezone beda — sudah di-fix pakai `UNIX_TIMESTAMP()` di SQL |
| Data double saat scan cepat | Pakai debounce di listener + `isCardOut()`                   |
| MQTT putus                  | Auto reconnect sudah ada, biarkan listener jalan             |
| `errno=10053` di Windows    | Sudah di-handle — error disembunyikan di listener            |
| Gerbang tidak terbuka       | Cek listener jalan, cek `PARKING_NAME` sama                  |

---

*UKK RPL 2025/2026 — Rekayasa Perangkat Lunak*
