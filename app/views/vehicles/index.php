<?php // app/views/vehicles/index.php ?>

<!-- ── HEADER + TOMBOL ADD ────────────────────────────────── -->
<div class="flex items-center justify-between mb-5">
  <div>
    <h2 class="font-semibold text-slate-800">Daftar Kendaraan Terdaftar</h2>
    <p class="text-slate-400 text-xs mt-0.5">Hanya kendaraan di sini yang dapat parkir</p>
  </div>
  <button onclick="openModal('modal-add')"
    class="inline-flex items-center gap-2 bg-blue-600 hover:bg-blue-500 text-white
           text-sm font-semibold px-4 py-2.5 rounded-xl transition shadow-sm active:scale-95">
    <i class="fa-solid fa-plus"></i> Tambah Kendaraan
  </button>
</div>

<!-- ── TABLE ─────────────────────────────────────────────── -->
<div class="bg-white rounded-2xl shadow-sm border border-slate-100 overflow-hidden">
  <div class="overflow-x-auto">
    <?php if (empty($vehicles)): ?>
      <div class="py-16 text-center">
        <i class="fa-solid fa-car text-4xl text-slate-200 block mb-3"></i>
        <p class="text-slate-400 text-sm">Belum ada kendaraan terdaftar.</p>
      </div>
    <?php else: ?>
      <table class="w-full text-sm" id="vehicle-table">
        <thead class="bg-slate-50 text-slate-500 text-xs uppercase tracking-wider">
          <tr>
            <th class="px-6 py-3.5 text-left font-semibold">No</th>
            <th class="px-6 py-3.5 text-left font-semibold">Card ID</th>
            <th class="px-6 py-3.5 text-left font-semibold">Jenis</th>
            <th class="px-6 py-3.5 text-left font-semibold">Pemilik</th>
            <th class="px-6 py-3.5 text-left font-semibold">Terdaftar</th>
            <th class="px-6 py-3.5 text-left font-semibold">Aksi</th>
          </tr>
        </thead>
        <tbody class="divide-y divide-slate-50" id="vehicle-tbody">
          <?php foreach ($vehicles as $i => $v): ?>
            <tr class="hover:bg-slate-50 transition" id="vrow-<?= $v['id'] ?>">
              <td class="px-6 py-3.5 text-slate-400"><?= $i+1 ?></td>
              <td class="px-6 py-3.5">
                <code class="bg-slate-100 text-blue-700 text-xs px-2 py-1 rounded-lg font-mono">
                  <?= htmlspecialchars($v['card_id']) ?>
                </code>
              </td>
              <td class="px-6 py-3.5">
                <?php if ($v['jenis']==='motor'): ?>
                  <span class="bg-blue-50 text-blue-700 text-xs font-semibold px-2.5 py-1 rounded-full">
                    <i class="fa-solid fa-motorcycle mr-1"></i>Motor
                  </span>
                <?php else: ?>
                  <span class="bg-violet-50 text-violet-700 text-xs font-semibold px-2.5 py-1 rounded-full">
                    <i class="fa-solid fa-car mr-1"></i>Mobil
                  </span>
                <?php endif; ?>
              </td>
              <td class="px-6 py-3.5 text-slate-700 font-medium"><?= htmlspecialchars($v['pemilik']) ?></td>
              <td class="px-6 py-3.5 text-slate-400 text-xs"><?= date('d/m/Y', strtotime($v['created_at'])) ?></td>
              <td class="px-6 py-3.5">
                <div class="flex items-center gap-2">
                  <button onclick='openEdit(<?= json_encode($v) ?>)'
                    class="inline-flex items-center gap-1.5 bg-amber-50 hover:bg-amber-100
                           text-amber-700 text-xs font-semibold px-3 py-1.5 rounded-lg transition">
                    <i class="fa-solid fa-pen-to-square"></i> Edit
                  </button>
                  <button onclick="deleteVehicle(<?= $v['id'] ?>, this)"
                    class="inline-flex items-center gap-1.5 bg-red-50 hover:bg-red-100
                           text-red-600 text-xs font-semibold px-3 py-1.5 rounded-lg transition">
                    <i class="fa-solid fa-trash"></i> Hapus
                  </button>
                </div>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    <?php endif; ?>
  </div>
</div>

<!-- ══════════════════════════════════════
     MODAL: Add Kendaraan
══════════════════════════════════════ -->
<div id="modal-add" class="fixed inset-0 bg-black/50 backdrop-blur-sm z-50 hidden flex items-center justify-center p-4">
  <div class="bg-white rounded-2xl shadow-2xl w-full max-w-md fade-in">
    <div class="flex items-center justify-between px-6 py-4 border-b border-slate-100">
      <h3 class="font-semibold text-slate-800">Tambah Kendaraan</h3>
      <button onclick="closeModal('modal-add')" class="text-slate-400 hover:text-slate-600 transition">
        <i class="fa-solid fa-xmark text-lg"></i>
      </button>
    </div>
    <form id="form-add" class="px-6 py-5 space-y-4">
      <div>
        <label class="block text-xs font-semibold text-slate-600 uppercase tracking-wider mb-1.5">Card ID (RFID UID)</label>
        <input type="text" name="card_id" placeholder="Contoh: A1B2C3D4" required
          class="w-full border border-slate-200 rounded-xl px-4 py-2.5 text-sm outline-none
                 focus:border-blue-500 focus:ring-2 focus:ring-blue-100 transition">
        <p class="text-xs text-slate-400 mt-1">Scan kartu di MQTTX untuk mendapatkan UID</p>
      </div>
      <div>
        <label class="block text-xs font-semibold text-slate-600 uppercase tracking-wider mb-1.5">Jenis Kendaraan</label>
        <select name="jenis" class="w-full border border-slate-200 rounded-xl px-4 py-2.5 text-sm outline-none
                 focus:border-blue-500 focus:ring-2 focus:ring-blue-100 transition">
          <option value="motor">Motor</option>
          <option value="mobil">Mobil</option>
        </select>
      </div>
      <div>
        <label class="block text-xs font-semibold text-slate-600 uppercase tracking-wider mb-1.5">Nama Pemilik</label>
        <input type="text" name="pemilik" placeholder="Nama pemilik kendaraan" required
          class="w-full border border-slate-200 rounded-xl px-4 py-2.5 text-sm outline-none
                 focus:border-blue-500 focus:ring-2 focus:ring-blue-100 transition">
      </div>
      <div class="flex gap-3 pt-2">
        <button type="submit"
          class="flex-1 bg-blue-600 hover:bg-blue-500 text-white font-semibold text-sm
                 py-2.5 rounded-xl transition active:scale-95">
          Simpan
        </button>
        <button type="button" onclick="closeModal('modal-add')"
          class="flex-1 bg-slate-100 hover:bg-slate-200 text-slate-700 font-semibold text-sm
                 py-2.5 rounded-xl transition">
          Batal
        </button>
      </div>
    </form>
  </div>
</div>

<!-- MODAL: Edit Kendaraan -->
<div id="modal-edit" class="fixed inset-0 bg-black/50 backdrop-blur-sm z-50 hidden flex items-center justify-center p-4">
  <div class="bg-white rounded-2xl shadow-2xl w-full max-w-md fade-in">
    <div class="flex items-center justify-between px-6 py-4 border-b border-slate-100">
      <h3 class="font-semibold text-slate-800">Edit Kendaraan</h3>
      <button onclick="closeModal('modal-edit')" class="text-slate-400 hover:text-slate-600 transition">
        <i class="fa-solid fa-xmark text-lg"></i>
      </button>
    </div>
    <form id="form-edit" class="px-6 py-5 space-y-4">
      <input type="hidden" name="id" id="edit-id">
      <div>
        <label class="block text-xs font-semibold text-slate-600 uppercase tracking-wider mb-1.5">Card ID</label>
        <input type="text" name="card_id" id="edit-card_id" required
          class="w-full border border-slate-200 rounded-xl px-4 py-2.5 text-sm outline-none
                 focus:border-blue-500 focus:ring-2 focus:ring-blue-100 transition">
      </div>
      <div>
        <label class="block text-xs font-semibold text-slate-600 uppercase tracking-wider mb-1.5">Jenis</label>
        <select name="jenis" id="edit-jenis"
          class="w-full border border-slate-200 rounded-xl px-4 py-2.5 text-sm outline-none
                 focus:border-blue-500 focus:ring-2 focus:ring-blue-100 transition">
          <option value="motor">Motor</option>
          <option value="mobil">Mobil</option>
        </select>
      </div>
      <div>
        <label class="block text-xs font-semibold text-slate-600 uppercase tracking-wider mb-1.5">Pemilik</label>
        <input type="text" name="pemilik" id="edit-pemilik" required
          class="w-full border border-slate-200 rounded-xl px-4 py-2.5 text-sm outline-none
                 focus:border-blue-500 focus:ring-2 focus:ring-blue-100 transition">
      </div>
      <div class="flex gap-3 pt-2">
        <button type="submit"
          class="flex-1 bg-amber-500 hover:bg-amber-400 text-white font-semibold text-sm
                 py-2.5 rounded-xl transition active:scale-95">
          Update
        </button>
        <button type="button" onclick="closeModal('modal-edit')"
          class="flex-1 bg-slate-100 hover:bg-slate-200 text-slate-700 font-semibold text-sm
                 py-2.5 rounded-xl transition">
          Batal
        </button>
      </div>
    </form>
  </div>
</div>

<script>
const BASE = '<?= BASE_URL ?>';

// ── Modal helpers ──────────────────────────────────────────────
function openModal(id)  { document.getElementById(id).classList.remove('hidden'); }
function closeModal(id) { document.getElementById(id).classList.add('hidden'); }

// ── Open edit modal with data ──────────────────────────────────
function openEdit(v) {
  document.getElementById('edit-id').value      = v.id;
  document.getElementById('edit-card_id').value = v.card_id;
  document.getElementById('edit-jenis').value   = v.jenis;
  document.getElementById('edit-pemilik').value = v.pemilik;
  openModal('modal-edit');
}

// ── Add form submit ────────────────────────────────────────────
document.getElementById('form-add').addEventListener('submit', async (e) => {
  e.preventDefault();
  const fd = new FormData(e.target);
  fd.append('action', 'store');
  const j = await apiPost(BASE + '/api/vehicles.php', Object.fromEntries(fd));
  if (j.success) {
    showToast(j.message, 'success');
    closeModal('modal-add');
    e.target.reset();
    setTimeout(() => location.reload(), 800);
  } else {
    showToast(j.message, 'error');
  }
});

// ── Edit form submit ───────────────────────────────────────────
document.getElementById('form-edit').addEventListener('submit', async (e) => {
  e.preventDefault();
  const fd = new FormData(e.target);
  fd.append('action', 'update');
  const j = await apiPost(BASE + '/api/vehicles.php', Object.fromEntries(fd));
  if (j.success) {
    showToast(j.message, 'success');
    closeModal('modal-edit');
    setTimeout(() => location.reload(), 800);
  } else {
    showToast(j.message, 'error');
  }
});

// ── Delete ─────────────────────────────────────────────────────
async function deleteVehicle(id, btn) {
  if (!confirm('Hapus kendaraan ini dari daftar?')) return;
  btn.disabled = true;
  const j = await apiPost(BASE + '/api/vehicles.php', { action: 'destroy', id });
  if (j.success) {
    showToast(j.message, 'success');
    document.getElementById('vrow-' + id)?.remove();
  } else {
    showToast(j.message, 'error');
    btn.disabled = false;
  }
}

// ── Close modal on outside click ──────────────────────────────
['modal-add','modal-edit'].forEach(id => {
  document.getElementById(id).addEventListener('click', (e) => {
    if (e.target.id === id) closeModal(id);
  });
});
</script>