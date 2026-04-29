<?php // app/views/auth/login.php ?>

<div class="w-full max-w-md fade-in" style="animation: fadeIn .4s ease">
  <style>
    @keyframes fadeIn { from{opacity:0;transform:translateY(20px)} to{opacity:1;transform:none} }
  </style>

  <!-- Logo -->
  <div class="text-center mb-8">
    <div class="inline-flex items-center justify-center w-16 h-16 bg-blue-600 rounded-2xl shadow-2xl shadow-blue-600/40 mb-4">
      <span class="text-white font-bold text-3xl">P</span>
    </div>
    <h1 class="text-white text-2xl font-bold">Smart Parking Pro</h1>
    <p class="text-slate-400 text-sm mt-1">Sistem Parkir Pintar Berbasis IoT</p>
  </div>

  <!-- Card -->
  <div class="bg-slate-800/80 backdrop-blur-sm border border-slate-700/50 rounded-2xl p-8 shadow-2xl">

    <!-- Error -->
    <?php if (!empty($error)): ?>
      <div class="flex items-center gap-2.5 bg-red-500/10 border border-red-500/30 text-red-400
                  text-sm rounded-xl px-4 py-3 mb-6">
        <i class="fa-solid fa-circle-exclamation"></i>
        <?= htmlspecialchars($error) ?>
      </div>
    <?php endif; ?>

    <!-- Form -->
    <form method="POST" action="<?= BASE_URL ?>/index.php?p=login&a=submit" class="space-y-5">

      <div>
        <label class="block text-slate-400 text-xs font-semibold uppercase tracking-wider mb-2">
          Username
        </label>
        <div class="relative">
          <i class="fa-solid fa-user absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-500 text-sm"></i>
          <input type="text" name="username" required autofocus
            class="w-full bg-slate-900/80 border border-slate-700 text-white rounded-xl
                   pl-10 pr-4 py-3 text-sm outline-none focus:border-blue-500 focus:ring-1
                   focus:ring-blue-500/50 transition placeholder-slate-600"
            placeholder="Masukkan username">
        </div>
      </div>

      <div>
        <label class="block text-slate-400 text-xs font-semibold uppercase tracking-wider mb-2">
          Password
        </label>
        <div class="relative">
          <i class="fa-solid fa-lock absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-500 text-sm"></i>
          <input type="password" name="password" id="pwd" required
            class="w-full bg-slate-900/80 border border-slate-700 text-white rounded-xl
                   pl-10 pr-11 py-3 text-sm outline-none focus:border-blue-500 focus:ring-1
                   focus:ring-blue-500/50 transition placeholder-slate-600"
            placeholder="Masukkan password">
          <button type="button" onclick="togglePwd()"
            class="absolute right-3.5 top-1/2 -translate-y-1/2 text-slate-500 hover:text-slate-300 transition">
            <i class="fa-solid fa-eye text-sm" id="eye-icon"></i>
          </button>
        </div>
      </div>

      <button type="submit"
        class="w-full bg-blue-600 hover:bg-blue-500 active:scale-[.98] text-white font-semibold
               rounded-xl py-3 mt-2 transition-all duration-150 shadow-lg shadow-blue-600/30
               flex items-center justify-center gap-2">
        <i class="fa-solid fa-right-to-bracket"></i> Masuk
      </button>
    </form>
  </div>

  <!-- Hint 
  <p class="text-center text-slate-600 text-xs mt-6">
    Default: <span class="text-slate-400">admin / password</span> &nbsp;|&nbsp; <span class="text-slate-400">petugas / password</span>
  </p> -->
</div>

<script>
function togglePwd() {
  const p = document.getElementById('pwd');
  const e = document.getElementById('eye-icon');
  if (p.type === 'password') {
    p.type = 'text';
    e.className = 'fa-solid fa-eye-slash text-sm';
  } else {
    p.type = 'password';
    e.className = 'fa-solid fa-eye text-sm';
  }
}
</script>