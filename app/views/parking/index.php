<?php // app/views/parking/index.php

// ── Helpers ───────────────────────────────────────────────────
function fmtTrxDt(?string $s): string { return $s ? date('d/m/Y H:i', strtotime($s)) : '-'; }
function fmtTrxDur(?int $m): string   { if($m===null) return '-'; $j=intdiv($m,60);$mn=$m%60; return $j>0?"{$j}j {$mn}m":"{$mn}m"; }
function fmtTrxFee(?int $n): string   { return $n!==null ? 'Rp '.number_format($n,0,',','.') : '-'; }
function badgeJenis(string $j): string {
    return $j==='motor'
      ? '<span class="bg-blue-50 text-blue-700 text-xs font-semibold px-2.5 py-1 rounded-full">Motor</span>'
      : '<span class="bg-violet-50 text-violet-700 text-xs font-semibold px-2.5 py-1 rounded-full">Mobil</span>';
}
?>

<!-- ── TAB NAVIGATION ────────────────────────────────────────── -->
<div class="flex items-center gap-1 bg-white rounded-2xl p-1.5 shadow-sm border border-slate-100 mb-5 w-fit">
  <?php foreach ([
    ['id'=>'tab-in',   'label'=>'🔵 Sedang Parkir',   'cnt'=>count($parkedList)],
    ['id'=>'tab-out',  'label'=>'🟡 Menunggu Bayar',   'cnt'=>count($checkoutList)],
    ['id'=>'tab-done', 'label'=>'🟢 Riwayat',           'cnt'=>count($historyList)],
  ] as $i => $tab): ?>
    <button id="<?= $tab['id'] ?>"
            onclick="switchTab('<?= $tab['id'] ?>')"
            class="tab-btn flex items-center gap-2 px-4 py-2.5 rounded-xl text-sm font-semibold transition-all duration-150
                   <?= $i===0 ? 'bg-blue-600 text-white shadow-sm' : 'text-slate-500 hover:text-slate-700 hover:bg-slate-50' ?>">
      <?= $tab['label'] ?>
      <span class="tab-count-<?= $i ?> text-xs px-2 py-0.5 rounded-full
                   <?= $i===0 ? 'bg-white/20 text-white' : 'bg-slate-100 text-slate-500' ?>">
        <?= $tab['cnt'] ?>
      </span>
    </button>
  <?php endforeach; ?>
</div>

<!-- ── PANEL IN ───────────────────────────────────────────── -->
<div id="panel-tab-in" class="tab-panel">
  <div class="bg-white rounded-2xl shadow-sm border border-slate-100 overflow-hidden">
    <div class="flex items-center justify-between px-6 py-4 border-b border-slate-100">
      <div>
        <h2 class="font-semibold text-slate-800">Kendaraan Sedang Parkir</h2>
        <p class="text-slate-400 text-xs mt-0.5">Data realtime — update otomatis setiap 3 detik</p>
      </div>
      <div class="flex items-center gap-2 text-xs text-emerald-600 font-semibold">
        <span class="w-2 h-2 bg-emerald-400 rounded-full animate-pulse"></span> Live
      </div>
    </div>
    <div class="overflow-x-auto" id="table-in-wrap">
      <?= buildTableIn($parkedList) ?>
    </div>
  </div>
</div>

<!-- ── PANEL OUT ──────────────────────────────────────────── -->
<div id="panel-tab-out" class="tab-panel hidden">
  <div class="bg-white rounded-2xl shadow-sm border border-slate-100 overflow-hidden">
    <div class="px-6 py-4 border-b border-slate-100">
      <h2 class="font-semibold text-slate-800">Menunggu Pembayaran</h2>
      <p class="text-slate-400 text-xs mt-0.5">Klik Buka Gate setelah pembayaran diterima</p>
    </div>
    <div class="overflow-x-auto" id="table-out-wrap">
      <?= buildTableOut($checkoutList) ?>
    </div>
  </div>
</div>

<!-- ── PANEL DONE ─────────────────────────────────────────── -->
<div id="panel-tab-done" class="tab-panel hidden">
  <div class="bg-white rounded-2xl shadow-sm border border-slate-100 overflow-hidden">
    <div class="px-6 py-4 border-b border-slate-100">
      <h2 class="font-semibold text-slate-800">Riwayat Transaksi Selesai</h2>
      <p class="text-slate-400 text-xs mt-0.5">100 transaksi terakhir</p>
    </div>
    <div class="overflow-x-auto" id="table-done-wrap">
      <?= buildTableDone($historyList) ?>
    </div>
  </div>
</div>

<?php
// ── PHP Builder Functions (dipakai juga oleh JS via API) ──────

function emptyState(string $msg): string {
    return '<div class="py-16 text-center">
      <i class="fa-regular fa-folder-open text-4xl text-slate-200 block mb-3"></i>
      <p class="text-slate-400 text-sm">'.$msg.'</p>
    </div>';
}

function buildTableIn(array $rows): string {
    if (empty($rows)) return emptyState('Tidak ada kendaraan yang sedang parkir');
    $h = '<table class="w-full text-sm">
      <thead class="bg-slate-50 text-slate-500 text-xs uppercase tracking-wider">
        <tr>
          <th class="px-6 py-3 text-left font-semibold">Card ID</th>
          <th class="px-6 py-3 text-left font-semibold">Pemilik</th>
          <th class="px-6 py-3 text-left font-semibold">Jenis</th>
          <th class="px-6 py-3 text-left font-semibold">Waktu Masuk</th>
          <th class="px-6 py-3 text-left font-semibold">Durasi</th>
        </tr>
      </thead><tbody class="divide-y divide-slate-50">';
    foreach ($rows as $r) {
        // Gunakan duration_live dari SQL (TIMESTAMPDIFF server-side)
        // agar tidak terpengaruh timezone browser vs server
        $dur = fmtTrxDur((int) max(0, $r['duration_live'] ?? 0));
        $h  .= '<tr class="hover:bg-slate-50 transition">
          <td class="px-6 py-3.5"><code class="bg-slate-100 text-blue-700 text-xs px-2 py-1 rounded-lg font-mono">'.htmlspecialchars($r['card_id']).'</code></td>
          <td class="px-6 py-3.5 text-slate-600">'.htmlspecialchars($r['pemilik'] ?? '-').'</td>
          <td class="px-6 py-3.5">'.badgeJenis($r['jenis']).'</td>
          <td class="px-6 py-3.5 text-slate-500">'.fmtTrxDt($r['checkin_time']).'</td>
          <td class="px-6 py-3.5 text-slate-600 font-medium">'.$dur.'</td>
        </tr>';
    }
    return $h . '</tbody></table>';
}

function buildTableOut(array $rows): string {
    if (empty($rows)) return emptyState('Tidak ada kendaraan menunggu pembayaran');
    $h = '<table class="w-full text-sm">
      <thead class="bg-slate-50 text-slate-500 text-xs uppercase tracking-wider">
        <tr>
          <th class="px-6 py-3 text-left font-semibold">Card ID</th>
          <th class="px-6 py-3 text-left font-semibold">Pemilik</th>
          <th class="px-6 py-3 text-left font-semibold">Jenis</th>
          <th class="px-6 py-3 text-left font-semibold">Durasi</th>
          <th class="px-6 py-3 text-left font-semibold">Biaya</th>
          <th class="px-6 py-3 text-left font-semibold">Aksi</th>
        </tr>
      </thead><tbody class="divide-y divide-slate-50">';
    foreach ($rows as $r) {
        $BASE_URL = BASE_URL;
        $h .= '<tr class="hover:bg-slate-50 transition" id="row-'.$r['id'].'">
          <td class="px-6 py-3.5"><code class="bg-slate-100 text-blue-700 text-xs px-2 py-1 rounded-lg font-mono">'.htmlspecialchars($r['card_id']).'</code></td>
          <td class="px-6 py-3.5 text-slate-600">'.htmlspecialchars($r['pemilik'] ?? '-').'</td>
          <td class="px-6 py-3.5">'.badgeJenis($r['jenis']).'</td>
          <td class="px-6 py-3.5 text-slate-600">'.fmtTrxDur($r['duration']).'</td>
          <td class="px-6 py-3.5 font-bold text-emerald-600">'.fmtTrxFee($r['fee']).'</td>
          <td class="px-6 py-3.5">
            <div class="flex items-center gap-2">
              <button onclick="approveGate('.$r['id'].',this)"
                class="inline-flex items-center gap-1.5 bg-emerald-600 hover:bg-emerald-500 text-white
                       text-xs font-semibold px-3.5 py-2 rounded-xl transition active:scale-95">
                <i class="fa-solid fa-door-open"></i> Buka Gate
              </button>
              <a href="'.$BASE_URL.'/index.php?p=parking&a=struk&id='.$r['id'].'" target="_blank"
                class="inline-flex items-center gap-1.5 bg-slate-100 hover:bg-slate-200 text-slate-700
                       text-xs font-semibold px-3.5 py-2 rounded-xl transition">
                <i class="fa-solid fa-print"></i> Struk
              </a>
            </div>
          </td>
        </tr>';
    }
    return $h . '</tbody></table>';
}

function buildTableDone(array $rows): string {
    if (empty($rows)) return emptyState('Belum ada riwayat transaksi selesai');
    $h = '<table class="w-full text-sm">
      <thead class="bg-slate-50 text-slate-500 text-xs uppercase tracking-wider">
        <tr>
          <th class="px-6 py-3 text-left font-semibold">Card ID</th>
          <th class="px-6 py-3 text-left font-semibold">Pemilik</th>
          <th class="px-6 py-3 text-left font-semibold">Jenis</th>
          <th class="px-6 py-3 text-left font-semibold">Masuk</th>
          <th class="px-6 py-3 text-left font-semibold">Keluar</th>
          <th class="px-6 py-3 text-left font-semibold">Durasi</th>
          <th class="px-6 py-3 text-left font-semibold">Biaya</th>
          <th class="px-6 py-3 text-left font-semibold">Disetujui</th>
        </tr>
      </thead><tbody class="divide-y divide-slate-50">';
    foreach ($rows as $r) {
        $h .= '<tr class="hover:bg-slate-50 transition">
          <td class="px-6 py-3.5"><code class="bg-slate-100 text-blue-700 text-xs px-2 py-1 rounded-lg font-mono">'.htmlspecialchars($r['card_id']).'</code></td>
          <td class="px-6 py-3.5 text-slate-600">'.htmlspecialchars($r['pemilik'] ?? '-').'</td>
          <td class="px-6 py-3.5">'.badgeJenis($r['jenis']).'</td>
          <td class="px-6 py-3.5 text-slate-500">'.fmtTrxDt($r['checkin_time']).'</td>
          <td class="px-6 py-3.5 text-slate-500">'.fmtTrxDt($r['checkout_time']).'</td>
          <td class="px-6 py-3.5 text-slate-600">'.fmtTrxDur($r['duration']).'</td>
          <td class="px-6 py-3.5 font-bold text-emerald-600">'.fmtTrxFee($r['fee']).'</td>
          <td class="px-6 py-3.5 text-slate-400 text-xs">'.htmlspecialchars($r['approved_nama'] ?? '-').'</td>
        </tr>';
    }
    return $h . '</tbody></table>';
}
?>

<script>
// ── Tab switching ──────────────────────────────────────────────
const TAB_IDS   = ['tab-in', 'tab-out', 'tab-done'];
const PANEL_IDS = ['panel-tab-in', 'panel-tab-out', 'panel-tab-done'];

function switchTab(activeId) {
  TAB_IDS.forEach(id => {
    const btn = document.getElementById(id);
    const isActive = id === activeId;
    btn.className = btn.className.replace(/bg-blue-600 text-white shadow-sm|text-slate-500 hover:text-slate-700 hover:bg-slate-50/g, '');
    btn.classList.add(...(isActive
      ? ['bg-blue-600','text-white','shadow-sm']
      : ['text-slate-500','hover:text-slate-700','hover:bg-slate-50']));
  });
  PANEL_IDS.forEach(id => {
    const show = id === 'panel-' + activeId;
    document.getElementById(id).classList.toggle('hidden', !show);
  });
}

// ── Approve gate ───────────────────────────────────────────────
async function approveGate(id, btn) {
  btn.disabled = true;
  btn.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i> Proses...';
  try {
    const j = await apiPost('<?= BASE_URL ?>/api/parking.php', { action: 'approve', id });
    if (j.success) {
      showToast(j.message, 'success');
      setTimeout(refreshData, 1200);
    } else {
      showToast(j.message, 'error');
      btn.disabled = false;
      btn.innerHTML = '<i class="fa-solid fa-door-open"></i> Buka Gate';
    }
  } catch(e) {
    showToast('Request gagal: ' + e.message, 'error');
    btn.disabled = false;
    btn.innerHTML = '<i class="fa-solid fa-door-open"></i> Buka Gate';
  }
}

// ── Realtime refresh (AJAX polling) ───────────────────────────
let lastCounts = { in: 0, out: 0, done: 0 };

async function refreshData() {
  try {
    const res = await fetch('<?= BASE_URL ?>/api/parking.php?action=data');
    const j   = await res.json();
    if (!j.success) return;

    const { parked, checkout, history, stats } = j.data;

    // Update table innerHTML
    document.getElementById('table-in-wrap').innerHTML   = buildIn(parked);
    document.getElementById('table-out-wrap').innerHTML  = buildOut(checkout);
    document.getElementById('table-done-wrap').innerHTML = buildDone(history);

    // Update tab count badges
    updateTabCount(0, parked.length);
    updateTabCount(1, checkout.length);
    updateTabCount(2, history.length);

    // Ring notification if new OUT appeared
    if (checkout.length > lastCounts.out) showToast('Kendaraan baru menunggu pembayaran', 'info');
    lastCounts = { in: parked.length, out: checkout.length, done: history.length };

  } catch(e) { console.warn('Refresh error:', e); }
}

function updateTabCount(idx, n) {
  const spans = document.querySelectorAll(`.tab-count-${idx}`);
  spans.forEach(s => s.textContent = n);
}

// ── JS table builders ─────────────────────────────────────────
function mono(s) {
  return `<code class="bg-slate-100 text-blue-700 text-xs px-2 py-1 rounded-lg font-mono">${s}</code>`;
}
function badge(j) {
  return j==='motor'
    ? '<span class="bg-blue-50 text-blue-700 text-xs font-semibold px-2.5 py-1 rounded-full">Motor</span>'
    : '<span class="bg-violet-50 text-violet-700 text-xs font-semibold px-2.5 py-1 rounded-full">Mobil</span>';
}
function empty(msg) {
  return `<div class="py-16 text-center">
    <i class="fa-regular fa-folder-open text-4xl text-slate-200 block mb-3"></i>
    <p class="text-slate-400 text-sm">${msg}</p></div>`;
}

function buildIn(rows) {
  if (!rows.length) return empty('Tidak ada kendaraan yang sedang parkir');
  let h = `<table class="w-full text-sm"><thead class="bg-slate-50 text-slate-500 text-xs uppercase tracking-wider">
    <tr>
      <th class="px-6 py-3 text-left font-semibold">Card ID</th>
      <th class="px-6 py-3 text-left font-semibold">Pemilik</th>
      <th class="px-6 py-3 text-left font-semibold">Jenis</th>
      <th class="px-6 py-3 text-left font-semibold">Waktu Masuk</th>
      <th class="px-6 py-3 text-left font-semibold">Durasi</th>
    </tr></thead><tbody class="divide-y divide-slate-50">`;
  rows.forEach(r => {
    h += `<tr class="hover:bg-slate-50 transition">
      <td class="px-6 py-3.5">${mono(r.card_id)}</td>
      <td class="px-6 py-3.5 text-slate-600">${r.pemilik||'-'}</td>
      <td class="px-6 py-3.5">${badge(r.jenis)}</td>
      <td class="px-6 py-3.5 text-slate-500">${fmtDt(r.checkin_time)}</td>
      <td class="px-6 py-3.5 text-slate-600 font-medium">${fmtDur(Math.max(0, r.duration_live ?? 0))}</td>
    </tr>`;
  });
  return h + '</tbody></table>';
}

function buildOut(rows) {
  if (!rows.length) return empty('Tidak ada kendaraan menunggu pembayaran');
  const base = '<?= BASE_URL ?>';
  let h = `<table class="w-full text-sm"><thead class="bg-slate-50 text-slate-500 text-xs uppercase tracking-wider">
    <tr>
      <th class="px-6 py-3 text-left font-semibold">Card ID</th>
      <th class="px-6 py-3 text-left font-semibold">Pemilik</th>
      <th class="px-6 py-3 text-left font-semibold">Jenis</th>
      <th class="px-6 py-3 text-left font-semibold">Durasi</th>
      <th class="px-6 py-3 text-left font-semibold">Biaya</th>
      <th class="px-6 py-3 text-left font-semibold">Aksi</th>
    </tr></thead><tbody class="divide-y divide-slate-50">`;
  rows.forEach(r => {
    h += `<tr class="hover:bg-slate-50 transition" id="row-${r.id}">
      <td class="px-6 py-3.5">${mono(r.card_id)}</td>
      <td class="px-6 py-3.5 text-slate-600">${r.pemilik||'-'}</td>
      <td class="px-6 py-3.5">${badge(r.jenis)}</td>
      <td class="px-6 py-3.5 text-slate-600">${fmtDur(r.duration)}</td>
      <td class="px-6 py-3.5 font-bold text-emerald-600">${fmtRp(r.fee)}</td>
      <td class="px-6 py-3.5">
        <div class="flex items-center gap-2">
          <button onclick="approveGate(${r.id},this)"
            class="inline-flex items-center gap-1.5 bg-emerald-600 hover:bg-emerald-500 text-white
                   text-xs font-semibold px-3.5 py-2 rounded-xl transition active:scale-95">
            <i class="fa-solid fa-door-open"></i> Buka Gate
          </button>
          <a href="${base}/index.php?p=parking&a=struk&id=${r.id}" target="_blank"
            class="inline-flex items-center gap-1.5 bg-slate-100 hover:bg-slate-200 text-slate-700
                   text-xs font-semibold px-3.5 py-2 rounded-xl transition">
            <i class="fa-solid fa-print"></i> Struk
          </a>
        </div>
      </td>
    </tr>`;
  });
  return h + '</tbody></table>';
}

function buildDone(rows) {
  if (!rows.length) return empty('Belum ada riwayat transaksi selesai');
  let h = `<table class="w-full text-sm"><thead class="bg-slate-50 text-slate-500 text-xs uppercase tracking-wider">
    <tr>
      <th class="px-6 py-3 text-left font-semibold">Card ID</th>
      <th class="px-6 py-3 text-left font-semibold">Pemilik</th>
      <th class="px-6 py-3 text-left font-semibold">Jenis</th>
      <th class="px-6 py-3 text-left font-semibold">Masuk</th>
      <th class="px-6 py-3 text-left font-semibold">Keluar</th>
      <th class="px-6 py-3 text-left font-semibold">Durasi</th>
      <th class="px-6 py-3 text-left font-semibold">Biaya</th>
    </tr></thead><tbody class="divide-y divide-slate-50">`;
  rows.forEach(r => {
    h += `<tr class="hover:bg-slate-50 transition">
      <td class="px-6 py-3.5">${mono(r.card_id)}</td>
      <td class="px-6 py-3.5 text-slate-600">${r.pemilik||'-'}</td>
      <td class="px-6 py-3.5">${badge(r.jenis)}</td>
      <td class="px-6 py-3.5 text-slate-500">${fmtDt(r.checkin_time)}</td>
      <td class="px-6 py-3.5 text-slate-500">${fmtDt(r.checkout_time)}</td>
      <td class="px-6 py-3.5 text-slate-600">${fmtDur(r.duration)}</td>
      <td class="px-6 py-3.5 font-bold text-emerald-600">${fmtRp(r.fee)}</td>
    </tr>`;
  });
  return h + '</tbody></table>';
}

// ── Auto-poll setiap 3 detik ───────────────────────────────────
setInterval(refreshData, 3000);
</script>