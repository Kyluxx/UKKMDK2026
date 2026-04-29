<?php // app/views/parking/struk.php
$t = $trx;
$v = $vehicle;
?>
<div class="center">
  <div class="bold" style="font-size:14px">SMART PARKING PRO</div>
  <div>UKK RPL 2025/2026</div>
  <div style="font-size:10px; color:#666"><?= MQTT_HOST ?> | <?= PARKING_NAME ?></div>
</div>
<div class="line"></div>

<div class="center bold">STRUK PARKIR</div>
<div class="center" style="font-size:10px; color:#666">
  <?= date('d/m/Y H:i:s') ?>
</div>
<div class="line"></div>

<div class="row"><span>No. Transaksi</span><span class="bold">#<?= $t['id'] ?></span></div>
<div class="row"><span>Card ID</span><span class="bold"><?= htmlspecialchars($t['card_id']) ?></span></div>
<div class="row"><span>Pemilik</span><span><?= htmlspecialchars($v['pemilik'] ?? '-') ?></span></div>
<div class="row"><span>Jenis</span><span class="bold" style="text-transform:capitalize"><?= $t['jenis'] ?></span></div>

<div class="line"></div>

<div class="row">
  <span>Waktu Masuk</span>
  <span><?= date('d/m/Y H:i', strtotime($t['checkin_time'])) ?></span>
</div>
<div class="row">
  <span>Waktu Keluar</span>
  <span><?= $t['checkout_time'] ? date('d/m/Y H:i', strtotime($t['checkout_time'])) : '-' ?></span>
</div>
<div class="row">
  <span>Durasi</span>
  <span class="bold">
    <?php
    $m = $t['duration'] ?? 0;
    echo intdiv($m,60).'j '.($m%60).'m';
    ?>
  </span>
</div>

<div class="line"></div>

<div class="row bold" style="font-size:14px">
  <span>TOTAL BAYAR</span>
  <span>Rp <?= number_format($t['fee'] ?? 0, 0, ',', '.') ?></span>
</div>

<div class="line"></div>
<div class="center" style="font-size:10px; color:#666; margin-top:6px">
  Terima kasih telah menggunakan layanan kami.<br>
  Selamat jalan dan berkendara dengan aman!
</div>