<!DOCTYPE html>
<html lang="id" class="h-full">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= htmlspecialchars($pageTitle ?? 'Smart Parking') ?> — Smart Parking Pro</title>
  <script src="https://cdn.tailwindcss.com"></script>
  <script>
    tailwind.config = {
      theme: {
        extend: {
          colors: {
            sidebar: '#0f172a',
            'sidebar-hover': '#1e293b',
          }
        }
      }
    }
  </script>
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
  <style>
    [x-cloak] { display: none; }
    .scrollbar-thin::-webkit-scrollbar { width: 4px; }
    .scrollbar-thin::-webkit-scrollbar-track { background: transparent; }
    .scrollbar-thin::-webkit-scrollbar-thumb { background: #334155; border-radius: 4px; }
    .fade-in { animation: fadeIn .25s ease; }
    @keyframes fadeIn { from { opacity:0; transform:translateY(4px); } to { opacity:1; transform:none; } }
    .toast { animation: slideUp .3s ease; }
    @keyframes slideUp { from { opacity:0; transform:translateY(20px); } to { opacity:1; transform:none; } }
  </style>
</head>
<body class="h-full bg-slate-100 flex overflow-hidden text-sm">

<!-- ═══════════════════════════════════════════
     SIDEBAR
═══════════════════════════════════════════ -->
<aside class="w-64 min-h-screen bg-sidebar flex flex-col flex-shrink-0 shadow-2xl">

  <!-- Logo -->
  <div class="px-6 py-5 border-b border-slate-800">
    <div class="flex items-center gap-3">
      <div class="w-9 h-9 bg-blue-600 rounded-xl flex items-center justify-center text-white font-bold text-lg shadow-lg">
        P
      </div>
      <div>
        <div class="text-white font-bold text-base leading-tight">Smart Parking</div>
        <div class="text-slate-500 text-xs">Pro System</div>
      </div>
    </div>
  </div>

  <!-- Nav -->
  <nav class="flex-1 px-3 py-4 space-y-0.5 overflow-y-auto scrollbar-thin">

    <?php
    $cur  = $_GET['p'] ?? 'dashboard';
    $navs = [
      ['p' => 'dashboard', 'icon' => 'fa-gauge-high',    'label' => 'Dashboard'],
      ['p' => 'parking',   'icon' => 'fa-square-parking', 'label' => 'Data Parkir'],
    ];
    if (Auth::isAdmin()) {
      $navs[] = ['p' => 'vehicles', 'icon' => 'fa-car',       'label' => 'Kendaraan'];
      $navs[] = ['p' => 'tarif',    'icon' => 'fa-tags',      'label' => 'Tarif & Kapasitas'];
    }
    foreach ($navs as $nav):
      $active = $cur === $nav['p'];
    ?>
    <a href="<?= BASE_URL ?>/index.php?p=<?= $nav['p'] ?>"
       class="flex items-center gap-3 px-3 py-2.5 rounded-lg transition-all duration-150 group
              <?= $active
                ? 'bg-blue-600 text-white shadow-lg shadow-blue-600/20'
                : 'text-slate-400 hover:bg-sidebar-hover hover:text-white' ?>">
      <i class="fa-solid <?= $nav['icon'] ?> w-4 text-center
         <?= $active ? 'text-white' : 'group-hover:text-blue-400' ?>"></i>
      <span class="font-medium text-[13px]"><?= $nav['label'] ?></span>
      <?php if ($active): ?>
        <span class="ml-auto w-1.5 h-1.5 bg-white rounded-full opacity-80"></span>
      <?php endif; ?>
    </a>
    <?php endforeach; ?>
  </nav>

  <!-- User info + logout -->
  <div class="px-3 py-4 border-t border-slate-800">
    <div class="flex items-center gap-3 px-3 py-2.5 rounded-lg bg-slate-800/50">
      <div class="w-8 h-8 rounded-full bg-blue-600 flex items-center justify-center text-white text-xs font-bold flex-shrink-0">
        <?= strtoupper(substr(Auth::user('nama') ?? 'U', 0, 1)) ?>
      </div>
      <div class="flex-1 min-w-0">
        <div class="text-white text-[12px] font-semibold truncate"><?= htmlspecialchars(Auth::user('nama') ?? '') ?></div>
        <div class="text-slate-500 text-[11px] capitalize"><?= Auth::role() ?></div>
      </div>
      <a href="<?= BASE_URL ?>/index.php?p=logout" title="Logout"
         class="text-slate-500 hover:text-red-400 transition-colors">
        <i class="fa-solid fa-right-from-bracket text-sm"></i>
      </a>
    </div>
  </div>
</aside>

<!-- ═══════════════════════════════════════════
     MAIN AREA
═══════════════════════════════════════════ -->
<div class="flex-1 flex flex-col overflow-hidden">

  <!-- Topbar -->
  <header class="bg-white border-b border-slate-200 px-6 py-3.5 flex items-center justify-between flex-shrink-0 shadow-sm">
    <div>
      <h1 class="font-semibold text-slate-800 text-base"><?= htmlspecialchars($pageTitle ?? '') ?></h1>
      <p class="text-slate-400 text-xs mt-0.5">
        <?= date('l, d F Y') ?> — Broker: <?= MQTT_HOST ?> / <?= PARKING_NAME ?>
      </p>
    </div>
    <div class="flex items-center gap-3">
      <div class="flex items-center gap-2 text-xs text-slate-500">
        <span class="w-2 h-2 rounded-full bg-emerald-400 animate-pulse"></span>
        MQTT Live
      </div>
    </div>
  </header>

  <!-- Content -->
  <main class="flex-1 overflow-y-auto p-6 scrollbar-thin">
    <?php require $contentView; ?>
  </main>

</div>

<!-- ═══════════════════════════════════════════
     TOAST NOTIFICATION
═══════════════════════════════════════════ -->
<div id="toast-container" class="fixed bottom-5 right-5 space-y-2 z-50 pointer-events-none"></div>

<script>
// ============================================================
// JS GLOBAL: Toast + Helpers
// ============================================================

// ── Toast ──────────────────────────────────────────────────
function showToast(message, type = 'success') {
  const colors = {
    success: 'bg-emerald-600 border-emerald-500',
    error  : 'bg-red-600 border-red-500',
    info   : 'bg-blue-600 border-blue-500',
  };
  const icons = { success: 'fa-check-circle', error: 'fa-circle-xmark', info: 'fa-info-circle' };

  const el = document.createElement('div');
  el.className = `toast pointer-events-auto flex items-center gap-3 px-4 py-3
                  text-white rounded-xl border shadow-2xl text-sm font-medium
                  ${colors[type] || colors.success}`;
  el.innerHTML = `<i class="fa-solid ${icons[type] || icons.success}"></i><span>${message}</span>`;

  const c = document.getElementById('toast-container');
  c.appendChild(el);
  setTimeout(() => { el.style.opacity='0'; el.style.transition='opacity .3s'; }, 3500);
  setTimeout(() => el.remove(), 3800);
}

// ── Confirm delete ─────────────────────────────────────────
function confirmDelete(msg) {
  return confirm(msg || 'Yakin ingin menghapus data ini?');
}

// ── Format currency ────────────────────────────────────────
function fmtRp(n) {
  if (n == null) return '-';
  return 'Rp ' + Number(n).toLocaleString('id-ID');
}

// ── Format datetime ────────────────────────────────────────
function fmtDt(s) {
  if (!s) return '-';
  const d = new Date(s.replace(' ', 'T'));
  return d.toLocaleDateString('id-ID', {day:'2-digit',month:'2-digit',year:'numeric'})
       + ' '
       + d.toLocaleTimeString('id-ID', {hour:'2-digit',minute:'2-digit'});
}

// ── Format duration ────────────────────────────────────────
function fmtDur(m) {
  if (m == null) return '-';
  const j = Math.floor(m/60), mn = m%60;
  return j > 0 ? `${j}j ${mn}m` : `${mn}m`;
}

// ── Duration since a datetime ──────────────────────────────
function durSince(dt) {
  const diff = Math.floor((Date.now() - new Date(dt.replace(' ','T'))) / 60000);
  return fmtDur(diff);
}

// ── AJAX POST helper ───────────────────────────────────────
async function apiPost(url, data) {
  const fd = new FormData();
  for (const [k, v] of Object.entries(data)) fd.append(k, v);
  const res  = await fetch(url, { method: 'POST', body: fd });
  return res.json();
}
</script>
</body>
</html>