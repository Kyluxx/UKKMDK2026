<?php
/**
 * phpMQTT - PHP MQTT Client (Fixed for Windows / HiveMQ)
 * -------------------------------------------------------
 * Perbaikan dari versi sebelumnya:
 *  - socketWrite() mendeteksi socket mati (errno 10053/10054/32)
 *    dan menandai $this->socket = null agar trigger reconnect
 *  - socketRead() tidak hang saat koneksi putus
 *  - isAlive() method untuk cek status koneksi
 *  - proc() return false saat koneksi putus (untuk reconnect di luar)
 *  - PINGREQ / PINGRESP lebih robust
 */
class phpMQTT {

    public  $socket         = null;
    private $msgid          = 1;
    private $keepalive      = 30;   
    private $timesinceping  = 0;
    private $pingPending    = false;
    public  $topics         = [];
    public  $debug          = false;
    public  $host;
    public  $port;
    public  $clientId;

    public function __construct(string $host, int $port, string $clientId) {
        $this->host     = $host;
        $this->port     = $port;
        $this->clientId = $clientId;
    }

    public function isAlive(): bool {
        return is_resource($this->socket) && !feof($this->socket);
    }

    public function connect(bool $clean = true, $will = null,
                            string $username = '', string $password = ''): bool
    {
        if (is_resource($this->socket)) {
            @fclose($this->socket);
            $this->socket = null;
        }

        $this->socket = @fsockopen($this->host, $this->port, $errno, $errstr, 10);
        if (!$this->socket) {
            if ($this->debug) error_log("phpMQTT: fsockopen gagal: $errstr ($errno)");
            return false;
        }
        stream_set_timeout($this->socket, 5);
        stream_set_blocking($this->socket, 0);

        $protocol = "MQTT";
        $version  = 0x04;

        $varhead  = $this->strWriteString($protocol);
        $varhead .= chr($version);

        $flags = 0;
        if ($clean)    $flags |= 0x02;
        if ($username) $flags |= 0x80;
        if ($password) $flags |= 0x40;

        $varhead .= chr($flags);
        $varhead .= chr($this->keepalive >> 8);
        $varhead .= chr($this->keepalive & 0xFF);
        $varhead .= $this->strWriteString($this->clientId);

        if ($username) $varhead .= $this->strWriteString($username);
        if ($password) $varhead .= $this->strWriteString($password);

        $packet = chr(0x10) . $this->varLen(strlen($varhead)) . $varhead;

        if (!$this->socketWrite($packet)) return false;

        $this->timesinceping = time();
        $this->pingPending   = false;

        // Baca CONNACK (tunggu hingga 3 detik)
        $resp     = '';
        $deadline = microtime(true) + 3;
        while (strlen($resp) < 4 && microtime(true) < $deadline) {
            $chunk = @fread($this->socket, 4 - strlen($resp));
            if ($chunk !== false) $resp .= $chunk;
            if (strlen($resp) < 4) usleep(100000);
        }

        if (strlen($resp) < 4 || ord($resp[0]) !== 0x20) {
            if ($this->debug) error_log("phpMQTT: CONNACK tidak diterima");
            return false;
        }
        $rc = ord($resp[3]);
        if ($rc !== 0) {
            if ($this->debug) error_log("phpMQTT: CONNACK error code $rc");
            return false;
        }

        return true;
    }

    public function subscribe(array $topics, int $qos = 0): void {
        $id     = $this->msgid++;
        $packet = chr($id >> 8) . chr($id & 0xFF);

        foreach ($topics as $topic => $qosLevel) {
            $packet            .= $this->strWriteString($topic);
            $packet            .= chr($qosLevel ?? $qos);
            $this->topics[$topic] = $qosLevel ?? $qos;
        }

        $header = chr(0x82) . $this->varLen(strlen($packet));
        $this->socketWrite($header . $packet);
    }

    public function publish(string $topic, string $content,
                            int $qos = 0, bool $retain = false): bool
    {
        $flags   = $retain ? 0x01 : 0x00;
        $flags  |= ($qos << 1);

        $varhead  = $this->strWriteString($topic);
        if ($qos > 0) {
            $id       = $this->msgid++;
            $varhead .= chr($id >> 8) . chr($id & 0xFF);
        }
        $varhead .= $content;

        $header = chr(0x30 | $flags) . $this->varLen(strlen($varhead));
        return $this->socketWrite($header . $varhead);
    }

    /**
     * Proses satu iterasi event loop.
     * Return false = koneksi putus, perlu reconnect di luar.
     */
    public function proc(callable $callback = null): bool {
        if (!$this->isAlive()) {
            $this->socket = null;
            return false;
        }

        $now = time();

        // Kirim PINGREQ sesuai interval keepalive
        if (!$this->pingPending && ($now - $this->timesinceping) >= $this->keepalive) {
            if ($this->debug) error_log("phpMQTT: Sending PINGREQ");
            $ok = $this->socketWrite(chr(0xC0) . chr(0x00));
            if (!$ok) return false;
            $this->pingPending   = true;
            $this->timesinceping = $now;
        }

        // Timeout PINGRESP
        if ($this->pingPending && ($now - $this->timesinceping) > 10) {
            if ($this->debug) error_log("phpMQTT: PINGRESP timeout");
            $this->socket = null;
            return false;
        }

        $byte = $this->socketRead(1);
        if ($byte === '') return true; // tidak ada data, normal

        $cmd = ord($byte);

        if (($cmd & 0xF0) === 0x30) {
            // PUBLISH
            $len = $this->readVarLen();
            if ($len === false) return false;

            $h = $this->socketRead(1);
            $l = $this->socketRead(1);
            if ($h === '' || $l === '') return false;

            $topicLen  = (ord($h) << 8) | ord($l);
            $topic     = $this->socketRead($topicLen);
            $remaining = $len - 2 - $topicLen;

            $qos = ($cmd >> 1) & 0x03;
            if ($qos > 0 && $remaining >= 2) {
                $mh        = $this->socketRead(1);
                $ml        = $this->socketRead(1);
                if ($mh === '' || $ml === '') return false;
                $msgid     = (ord($mh) << 8) | ord($ml);
                $remaining -= 2;
                if ($qos === 1) {
                    $this->socketWrite(
                        chr(0x40) . chr(0x02) . chr($msgid >> 8) . chr($msgid & 0xFF)
                    );
                }
            }

            $msg = $remaining > 0 ? $this->socketRead($remaining) : '';
            if ($this->debug) error_log("phpMQTT RECV: [$topic] $msg");
            if ($callback) $callback($topic, $msg);
            $this->timesinceping = time();

        } elseif ($cmd === 0xD0) {
            // PINGRESP
            $this->socketRead(1);
            $this->pingPending   = false;
            $this->timesinceping = time();
            if ($this->debug) error_log("phpMQTT: PINGRESP OK");

        } else {
            // Paket lain (SUBACK, dll) — baca dan buang
            $len = $this->readVarLen();
            if ($len !== false && $len > 0) $this->socketRead($len);
        }

        return true;
    }

    public function close(): void {
        if (is_resource($this->socket)) {
            @$this->socketWrite(chr(0xE0) . chr(0x00));
            @fclose($this->socket);
        }
        $this->socket = null;
    }

    // ── Private helpers ───────────────────────────────────

    private function socketWrite(string $data): bool {
        if (!is_resource($this->socket)) return false;

        $len     = strlen($data);
        $written = 0;
        $retries = 0;

        while ($written < $len && $retries < 3) {
            // Suppress notice (errno 10053 dll), handle manual
            $prev   = error_reporting(0);
            $result = fwrite($this->socket, substr($data, $written));
            error_reporting($prev);

            if ($result === false || $result === 0) {
                if (feof($this->socket)) {
                    if ($this->debug) error_log("phpMQTT: feof pada write");
                    @fclose($this->socket);
                    $this->socket = null;
                    return false;
                }
                $retries++;
                usleep(50000);
                continue;
            }

            $written += $result;
            $retries  = 0;
        }

        if ($written < $len) {
            if ($this->debug) error_log("phpMQTT: partial write ($written/$len)");
            @fclose($this->socket);
            $this->socket = null;
            return false;
        }

        return true;
    }

    private function socketRead(int $len): string {
        if (!is_resource($this->socket)) return '';

        $data     = '';
        $deadline = microtime(true) + 2;

        while (strlen($data) < $len && microtime(true) < $deadline) {
            if (feof($this->socket)) {
                if ($this->debug) error_log("phpMQTT: feof pada read");
                @fclose($this->socket);
                $this->socket = null;
                return '';
            }
            $chunk = @fread($this->socket, $len - strlen($data));
            if ($chunk !== false && $chunk !== '') {
                $data .= $chunk;
            } else {
                usleep(5000);
            }
        }

        return $data;
    }

    private function readVarLen() {
        $multiplier = 1;
        $value      = 0;
        $i          = 0;
        do {
            $raw = $this->socketRead(1);
            if ($raw === '') return false;
            $byte        = ord($raw);
            $value      += ($byte & 0x7F) * $multiplier;
            $multiplier *= 128;
            if (++$i > 4) return false;
        } while ($byte & 0x80);
        return $value;
    }

    private function varLen(int $len): string {
        $packet = '';
        do {
            $digit   = $len % 128;
            $len     = intdiv($len, 128);
            if ($len > 0) $digit |= 0x80;
            $packet .= chr($digit);
        } while ($len > 0);
        return $packet;
    }

    private function strWriteString(string $str): string {
        $l = strlen($str);
        return chr($l >> 8) . chr($l & 0xFF) . $str;
    }
}