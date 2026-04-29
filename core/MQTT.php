<?php
// ============================================================
// FILE    : core/MQTT.php
// PURPOSE : Wrapper publish/subscribe MQTT — reusable oleh
//           Controller dan mqtt/listener.php
// ============================================================
class MQTT
{
    // ============================
    // FUNCTION : publish
    // PURPOSE  : Publish satu pesan ke broker lalu tutup koneksi
    //            Menggunakan koneksi terpisah agar aman dipanggil
    //            dari web request maupun CLI
    // INPUT    : $topic   (string) - topic MQTT tujuan
    //            $message (string) - isi pesan
    //            $retries (int)    - jumlah retry jika gagal
    // OUTPUT   : bool - true jika berhasil
    // ============================
    public static function publish(string $topic, string $message, int $retries = 3): bool
    {
        for ($i = 0; $i < $retries; $i++) {
            $clientId = 'PHP_Pub_' . uniqid();
            $mqtt     = new phpMQTT(MQTT_HOST, MQTT_PORT, $clientId);

            if ($mqtt->connect(true)) {
                $mqtt->publish($topic, $message, 0);
                usleep(250_000);   // 250ms flush
                $mqtt->close();
                self::log("[$topic] => $message");
                return true;
            }
            sleep(1);
        }
        self::log("Gagal publish ke $topic", 'ERROR');
        return false;
    }

    // ============================
    // FUNCTION : createSubscriber
    // PURPOSE  : Buat instance phpMQTT yang siap subscribe
    //            Digunakan oleh mqtt/listener.php
    // INPUT    : $clientId (string) - unique identifier
    // OUTPUT   : phpMQTT|null
    // ============================
    public static function createSubscriber(string $clientId): ?phpMQTT
    {
        $mqtt = new phpMQTT(MQTT_HOST, MQTT_PORT, $clientId);
        $mqtt->debug = false;

        self::log("Menghubungkan ke " . MQTT_HOST . ':' . MQTT_PORT);

        if (!$mqtt->connect(true)) {
            self::log("Koneksi gagal!", 'ERROR');
            return null;
        }

        self::log("Terhubung ke broker MQTT ✓");
        return $mqtt;
    }

    // ============================
    // FUNCTION : log
    // PURPOSE  : Log seragam untuk CLI output
    // INPUT    : $msg (string), $level (string)
    // OUTPUT   : void
    // ============================
    public static function log(string $msg, string $level = 'INFO'): void
    {
        if (php_sapi_name() === 'cli') {
            echo '[' . date('H:i:s') . "] [MQTT/$level] $msg" . PHP_EOL;
        }
    }
}