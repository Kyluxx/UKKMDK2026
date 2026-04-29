<?php // app/views/dashboard/index.php

// Helper: format durasi menit → "Xj Ym"
function fmtDurDash(?int $m): string {
    if ($m === null) return '-';
    $j = intdiv($m, 60); $mn = $m % 60;
    return $j > 0 ? "{$j}j {$mn}m" : "{$mn}m";
}
// Helper: format rupiah
function fmtRpDash(?int $n): string {
    if ($n === null) return '-';
    return 'Rp ' . number_format($n, 0, ',', '.');
}
// Helper: datetime
function fmtDtDash(?string $dt): string {
    if (!$dt) return '-';
    return date('d/m/Y H:i', strtotime($dt));
}

// Kapasitas per jenis
$kapMap = [];
foreach ($kapasitas as $k) $kapMap[$k['jenis']] = $k['max_kapasitas'];
$maxMotor  = $kapMap['motor'] ?? 30;
$maxMobil  = $kapMap['mobil'] ?? 10;
$pctMotor  = $maxMotor > 0 ? round($isiMotor / $maxMotor * 100) : 0;
$pctMobil  = $maxMobil > 0 ? round($isiMobil / $maxMobil * 100) : 0;
?>

<!-- ── STATS CARDS ─────────────────────────────────────────── -->
<div class="grid grid-cols-2 lg:grid-cols-4 gap-4 mb-6">

  <!-- Sedang Parkir -->
  <div class="bg-white rounded-2xl p-5 shadow-sm border border-slate-100 hover:shadow-md transition">
    <div class="flex items-center justify-between mb-3">
      <div class="w-10 h-10 bg-blue-100 rounded-xl flex items-center justify-center">
        <i class="fa-solid fa-car text-blue-600 text-base"></i>
      </div>
      <span class="text-xs font-semibold text-blue-600 bg-blue-50 px-2.5 py-1 rounded-full">IN</span>
    </div>
    <div class="text-3xl font-bold text-slate-800" id="stat-in"><?= $stats['in'] ?></div>
    <div class="text-slate-500 text-xs mt-1">Sedang Parkir</div>
  </div>

  <!-- Menunggu Bayar -->
  <div class="bg-white rounded-2xl p-5 shadow-sm border border-slate-100 hover:shadow-md transition">
    <div class="flex items-center justify-between mb-3">
      <div class="w-10 h-10 bg-amber-100 rounded-xl flex items-center justify-center">
        <i class="fa-solid fa-clock text-amber-600 text-base"></i>
      </div>
      <span class="text-xs font-semibold text-amber-600 bg-amber-50 px-2.5 py-1 rounded-full">OUT</span>
    </div>
    <div class="text-3xl font-bold text-slate-800" id="stat-out"><?= $stats['out'] ?></div>
    <div class="text-slate-500 text-xs mt-1">Menunggu Pembayaran</div>
  </div>

  <!-- Selesai Hari Ini -->
  <div class="bg-white rounded-2xl p-5 shadow-sm border border-slate-100 hover:shadow-md transition">
    <div class="flex items-center justify-between mb-3">
      <div class="w-10 h-10 bg-emerald-100 rounded-xl flex items-center justify-center">
        <i class="fa-solid fa-circle-check text-emerald-600 text-base"></i>
      </div>
      <span class="text-xs font-semibold text-emerald-600 bg-emerald-50 px-2.5 py-1 rounded-full">Hari Ini</span>
    </div>
    <div class="text-3xl font-bold text-slate-800" id="stat-done"><?= $stats['done_today'] ?></div>
    <div class="text-slate-500 text-xs mt-1">Transaksi Selesai</div>
  </div>

  <!-- Pendapatan Hari Ini -->
  <div class="bg-gradient-to-br from-blue-600 to-blue-700 rounded-2xl p-5 shadow-sm hover:shadow-lg transition">
    <div class="flex items-center justify-between mb-3">
      <div class="w-10 h-10 bg-white/20 rounded-xl flex items-center justify-center">
        <i class="fa-solid fa-money-bill-wave text-white text-base"></i>
      </div>
      <span class="text-xs font-semibold text-blue-100 bg-white/15 px-2.5 py-1 rounded-full">Revenue</span>
    </div>
    <div class="text-xl font-bold text-white" id="stat-rev">Rp <?= number_format($stats['revenue_today'], 0, ',', '.') ?></div>
    <div class="text-blue-200 text-xs mt-1">Pendapatan Hari Ini</div>
  </div>
</div>

<!-- ── KAPASITAS ──────────────────────────────────────────── -->
<div class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-6">

  <?php foreach ([
    ['jenis'=>'motor','isi'=>$isiMotor,'max'=>$maxMotor,'pct'=>$pctMotor,'color'=>'blue'],
    ['jenis'=>'mobil','isi'=>$isiMobil,'max'=>$maxMobil,'pct'=>$pctMobil,'color'=>'violet'],
  ] as $kap):
    $c     = $kap['color'];
    $pct   = $kap['pct'];
    $warn  = $pct >= 80;
    $full  = $pct >= 100;
    $barC  = $full ? 'bg-red-500' : ($warn ? 'bg-amber-400' : "bg-{$c}-500");
  ?>
  <div class="bg-white rounded-2xl p-5 shadow-sm border border-slate-100">
    <div class="flex items-center justify-between mb-3">
      <div class="flex items-center gap-2.5">
        <i class="fa-solid <?= $kap['jenis']==='motor' ? 'fa-motorcycle' : 'fa-car' ?> text-<?= $c ?>-600 text-lg"></i>
        <span class="font-semibold text-slate-700 capitalize"><?= $kap['jenis'] ?></span>
      </div>
      <span class="text-sm font-bold <?= $full?'text-red-600':($warn?'text-amber-600':'text-slate-600') ?>">
        <?= $kap['isi'] ?> / <?= $kap['max'] ?> slot
      </span>
    </div>
    <div class="h-2.5 bg-slate-100 rounded-full overflow-hidden">
      <div class="h-full <?= $barC ?> rounded-full transition-all duration-500"
           style="width: <?= min($pct,100) ?>%"></div>
    </div>
    <div class="text-xs text-slate-400 mt-2">
      <?= $pct ?>% terisi
      <?= $full ? '— <span class="text-red-500 font-semibold">PENUH</span>' : '' ?>
    </div>
  </div>
  <?php endforeach; ?>
</div>

<!-- ── RECENT HISTORY ──────────────────────────────────────── -->
<div class="bg-white rounded-2xl shadow-sm border border-slate-100 overflow-hidden">
  <div class="flex items-center justify-between px-6 py-4 border-b border-slate-100">
    <div>
      <h2 class="font-semibold text-slate-800">Transaksi Terbaru</h2>
      <p class="text-slate-400 text-xs mt-0.5">5 transaksi terakhir selesai</p>
    </div>
    <a href="<?= BASE_URL ?>/index.php?p=parking"
       class="text-blue-600 hover:text-blue-700 text-xs font-semibold flex items-center gap-1">
      Lihat Semua <i class="fa-solid fa-arrow-right text-[10px]"></i>
    </a>
  </div>

  <?php if (empty($recent)): ?>
    <div class="py-10 text-center text-slate-400 text-sm">
      <i class="fa-regular fa-clock-rotate-left text-3xl mb-3 block text-slate-300"></i>
      Belum ada riwayat transaksi
    </div>
  <?php else: ?>
    <div class="overflow-x-auto">
      <table class="w-full text-sm">
        <thead class="bg-slate-50 text-slate-500 text-xs uppercase tracking-wider">
          <tr>
            <th class="px-6 py-3 text-left font-semibold">Card ID</th>
            <th class="px-6 py-3 text-left font-semibold">Jenis</th>
            <th class="px-6 py-3 text-left font-semibold">Check-In</th>
            <th class="px-6 py-3 text-left font-semibold">Check-Out</th>
            <th class="px-6 py-3 text-left font-semibold">Durasi</th>
            <th class="px-6 py-3 text-left font-semibold">Biaya</th>
          </tr>
        </thead>
        <tbody class="divide-y divide-slate-50">
          <?php foreach ($recent as $row): ?>
            <tr class="hover:bg-slate-50 transition">
              <td class="px-6 py-3.5">
                <code class="bg-slate-100 text-blue-700 text-xs px-2 py-1 rounded-lg font-mono">
                  <?= htmlspecialchars($row['card_id']) ?>
                </code>
              </td>
              <td class="px-6 py-3.5">
                <span class="<?= $row['jenis']==='motor' ? 'bg-blue-50 text-blue-700' : 'bg-violet-50 text-violet-700' ?>
                              text-xs font-semibold px-2.5 py-1 rounded-full capitalize">
                  <?= $row['jenis'] ?>
                </span>
              </td>
              <td class="px-6 py-3.5 text-slate-500"><?= fmtDtDash($row['checkin_time']) ?></td>
              <td class="px-6 py-3.5 text-slate-500"><?= fmtDtDash($row['checkout_time']) ?></td>
              <td class="px-6 py-3.5 text-slate-600"><?= fmtDurDash($row['duration']) ?></td>
              <td class="px-6 py-3.5 text-emerald-600 font-semibold"><?= fmtRpDash($row['fee']) ?></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php endif; ?>
</div>

<!-- ── Auto-refresh stats setiap 5 detik ──────────────────── -->
<script>
setInterval(async () => {
  try {
    const res = await fetch('<?= BASE_URL ?>/api/parking.php?action=data');
    const j   = await res.json();
    if (!j.success) return;
    const s = j.data.stats;
    document.getElementById('stat-in').textContent   = s.in;
    document.getElementById('stat-out').textContent  = s.out;
    document.getElementById('stat-done').textContent = s.done_today;
    document.getElementById('stat-rev').textContent  = 'Rp ' + Number(s.revenue_today).toLocaleString('id-ID');
  } catch(e) {}
}, 5000);
</script>