<?php // app/views/tarif/index.php

// Build lookup maps
$tarifMap = [];
foreach ($tarif as $t) $tarifMap[$t['jenis']] = $t;
$kapMap   = [];
foreach ($kapasitas as $k) $kapMap[$k['jenis']] = $k;
?>

<div class="grid grid-cols-1 lg:grid-cols-2 gap-6">

  <!-- ── TARIF ─────────────────────────────────────────── -->
  <div class="bg-white rounded-2xl shadow-sm border border-slate-100 overflow-hidden">
    <div class="px-6 py-4 border-b border-slate-100">
      <h2 class="font-semibold text-slate-800 flex items-center gap-2">
        <i class="fa-solid fa-tags text-blue-600"></i> Tarif Parkir
      </h2>
      <p class="text-slate-400 text-xs mt-0.5">Harga dibulatkan ke atas per jam</p>
    </div>
    <div class="p-6 space-y-5">

      <?php foreach (['motor'=>'fa-motorcycle', 'mobil'=>'fa-car'] as $jenis => $icon): ?>
        <?php $row = $tarifMap[$jenis] ?? null; ?>
        <div class="border border-slate-200 rounded-xl p-4">
          <div class="flex items-center gap-3 mb-4">
            <div class="w-9 h-9 rounded-xl <?= $jenis==='motor' ? 'bg-blue-100' : 'bg-violet-100' ?> flex items-center justify-center">
              <i class="fa-solid <?= $icon ?> <?= $jenis==='motor' ? 'text-blue-600' : 'text-violet-600' ?>"></i>
            </div>
            <div>
              <div class="font-semibold text-slate-800 capitalize"><?= $jenis ?></div>
              <div class="text-xs text-slate-400">
                Tarif saat ini:
                <span class="font-bold text-emerald-600" id="tarif-val-<?= $jenis ?>">
                  Rp <?= number_format($row['harga_per_jam'] ?? 2000, 0, ',', '.') ?>/jam
                </span>
              </div>
            </div>
          </div>
          <form class="form-tarif flex gap-2" data-jenis="<?= $jenis ?>">
            <div class="relative flex-1">
              <span class="absolute left-3 top-1/2 -translate-y-1/2 text-slate-400 text-sm font-medium">Rp</span>
              <input type="number" name="harga" min="500" step="500"
                value="<?= $row['harga_per_jam'] ?? 2000 ?>"
                class="w-full border border-slate-200 rounded-xl pl-9 pr-4 py-2.5 text-sm outline-none
                       focus:border-blue-500 focus:ring-2 focus:ring-blue-100 transition">
            </div>
            <button type="submit"
              class="bg-blue-600 hover:bg-blue-500 text-white font-semibold text-sm
                     px-4 py-2.5 rounded-xl transition active:scale-95">
              Simpan
            </button>
          </form>
        </div>
      <?php endforeach; ?>
    </div>
  </div>

  <!-- ── KAPASITAS ─────────────────────────────────────── -->
  <div class="bg-white rounded-2xl shadow-sm border border-slate-100 overflow-hidden">
    <div class="px-6 py-4 border-b border-slate-100">
      <h2 class="font-semibold text-slate-800 flex items-center gap-2">
        <i class="fa-solid fa-warehouse text-emerald-600"></i> Kapasitas Parkir
      </h2>
      <p class="text-slate-400 text-xs mt-0.5">Batas maksimum kendaraan per jenis</p>
    </div>
    <div class="p-6 space-y-5">

      <?php foreach (['motor'=>'fa-motorcycle', 'mobil'=>'fa-car'] as $jenis => $icon): ?>
        <?php $row = $kapMap[$jenis] ?? null; ?>
        <div class="border border-slate-200 rounded-xl p-4">
          <div class="flex items-center gap-3 mb-4">
            <div class="w-9 h-9 rounded-xl <?= $jenis==='motor' ? 'bg-blue-100' : 'bg-violet-100' ?> flex items-center justify-center">
              <i class="fa-solid <?= $icon ?> <?= $jenis==='motor' ? 'text-blue-600' : 'text-violet-600' ?>"></i>
            </div>
            <div>
              <div class="font-semibold text-slate-800 capitalize"><?= $jenis ?></div>
              <div class="text-xs text-slate-400">
                Kapasitas saat ini:
                <span class="font-bold text-blue-600" id="kap-val-<?= $jenis ?>">
                  <?= $row['max_kapasitas'] ?? 20 ?> slot
                </span>
              </div>
            </div>
          </div>
          <form class="form-kap flex gap-2" data-jenis="<?= $jenis ?>">
            <input type="number" name="max" min="1" max="500"
              value="<?= $row['max_kapasitas'] ?? 20 ?>"
              class="flex-1 border border-slate-200 rounded-xl px-4 py-2.5 text-sm outline-none
                     focus:border-blue-500 focus:ring-2 focus:ring-blue-100 transition">
            <button type="submit"
              class="bg-emerald-600 hover:bg-emerald-500 text-white font-semibold text-sm
                     px-4 py-2.5 rounded-xl transition active:scale-95">
              Simpan
            </button>
          </form>
        </div>
      <?php endforeach; ?>
    </div>
  </div>

</div>

<!-- ── Tabel Ringkasan ──────────────────────────────────────── -->
<div class="bg-white rounded-2xl shadow-sm border border-slate-100 overflow-hidden mt-6">
  <div class="px-6 py-4 border-b border-slate-100">
    <h2 class="font-semibold text-slate-800">Ringkasan Konfigurasi</h2>
  </div>
  <div class="overflow-x-auto">
    <table class="w-full text-sm">
      <thead class="bg-slate-50 text-slate-500 text-xs uppercase tracking-wider">
        <tr>
          <th class="px-6 py-3.5 text-left font-semibold">Jenis</th>
          <th class="px-6 py-3.5 text-left font-semibold">Tarif/Jam</th>
          <th class="px-6 py-3.5 text-left font-semibold">Tarif 2 Jam</th>
          <th class="px-6 py-3.5 text-left font-semibold">Kapasitas Max</th>
        </tr>
      </thead>
      <tbody class="divide-y divide-slate-50" id="summary-tbody">
        <?php foreach (['motor','mobil'] as $j):
          $t  = $tarifMap[$j] ?? ['harga_per_jam' => 2000];
          $kp = $kapMap[$j]   ?? ['max_kapasitas'  => 20];
        ?>
          <tr class="hover:bg-slate-50">
            <td class="px-6 py-3.5 font-semibold capitalize"><?= $j ?></td>
            <td class="px-6 py-3.5 text-emerald-600 font-bold">
              Rp <?= number_format($t['harga_per_jam'], 0, ',', '.') ?>
            </td>
            <td class="px-6 py-3.5 text-slate-600">
              Rp <?= number_format($t['harga_per_jam'] * 2, 0, ',', '.') ?>
            </td>
            <td class="px-6 py-3.5 text-blue-600 font-bold"><?= $kp['max_kapasitas'] ?> slot</td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>

<script>
const BASE = '<?= BASE_URL ?>';

// ── Submit tarif forms ─────────────────────────────────────────
document.querySelectorAll('.form-tarif').forEach(form => {
  form.addEventListener('submit', async (e) => {
    e.preventDefault();
    const jenis = form.dataset.jenis;
    const harga = form.querySelector('[name=harga]').value;
    const j = await apiPost(BASE + '/api/tarif.php', { action:'update_tarif', jenis, harga });
    if (j.success) {
      showToast(j.message, 'success');
      document.getElementById('tarif-val-' + jenis).textContent =
        'Rp ' + Number(harga).toLocaleString('id-ID') + '/jam';
    } else {
      showToast(j.message, 'error');
    }
  });
});

// ── Submit kapasitas forms ─────────────────────────────────────
document.querySelectorAll('.form-kap').forEach(form => {
  form.addEventListener('submit', async (e) => {
    e.preventDefault();
    const jenis = form.dataset.jenis;
    const max   = form.querySelector('[name=max]').value;
    const j = await apiPost(BASE + '/api/tarif.php', { action:'update_kapasitas', jenis, max });
    if (j.success) {
      showToast(j.message, 'success');
      document.getElementById('kap-val-' + jenis).textContent = max + ' slot';
    } else {
      showToast(j.message, 'error');
    }
  });
});
</script>