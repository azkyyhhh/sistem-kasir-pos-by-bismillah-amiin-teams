<?php
// Komponen UI bersama: Bottom Navigation & Drawer "Lainnya"

function render_bottom_nav(string $active = 'dashboard', bool $isOwner = false): void
{
    $tabs = [
        'dashboard' => ['href' => 'dashboard.php', 'label' => 'Dashboard', 'icon' => '<path d="m3 9 9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/><polyline points="9 22 9 12 15 12 15 22"/>'],
        'kasir'     => ['href' => 'kasir.php',     'label' => 'Kasir',     'icon' => '<rect x="2" y="4" width="20" height="16" rx="2"/><path d="M6 8h.01M10 8h.01M14 8h.01M18 8h.01M6 12h.01M10 12h.01M14 12h.01M18 12h.01M6 16h12"/>'],
        'stok'      => ['href' => 'barang.php',    'label' => 'Stok',      'icon' => '<path d="M21 16V8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4a2 2 0 0 0-1 1.73v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4a2 2 0 0 0 1-1.73Z"/><polyline points="3.27 6.96 12 12.01 20.73 6.96"/><line x1="12" y1="22.08" x2="12" y2="12"/>'],
        'kasbon'    => ['href' => 'kasbon.php',    'label' => 'Kasbon',    'icon' => '<path d="M2 3h6a4 4 0 0 1 4 4v14a3 3 0 0 0-3-3H2z"/><path d="M22 3h-6a4 4 0 0 0-4 4v14a3 3 0 0 1 3-3h7z"/>'],
    ];
    $isMoreActive = $active === 'lainnya';
    ?>
    <nav class="bottom-nav" aria-label="Navigasi Utama">
      <?php foreach ($tabs as $key => $t): ?>
        <a href="<?= e($t['href']) ?>" class="nav-item <?= $active === $key ? 'active' : '' ?>">
          <div class="nav-icon-wrap">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
              <?= $t['icon'] ?>
            </svg>
          </div>
          <span><?= e($t['label']) ?></span>
        </a>
      <?php endforeach; ?>
      <button type="button" class="nav-item <?= $isMoreActive ? 'active' : '' ?>" id="btnMoreMenu" aria-haspopup="dialog" aria-controls="moreMenuModal">
        <div class="nav-icon-wrap">
          <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
            <circle cx="5" cy="12" r="1.5" fill="currentColor"/><circle cx="12" cy="12" r="1.5" fill="currentColor"/><circle cx="19" cy="12" r="1.5" fill="currentColor"/>
          </svg>
        </div>
        <span>Lainnya</span>
      </button>
    </nav>

    <div class="more-modal-backdrop" id="moreMenuModal" hidden>
      <div class="more-modal-sheet" role="dialog" aria-modal="true" aria-labelledby="moreMenuTitle">
        <div class="more-modal-header">
          <h3 id="moreMenuTitle">Menu Lainnya</h3>
          <button type="button" class="more-modal-close" id="btnCloseMoreMenu" aria-label="Tutup">&times;</button>
        </div>
        <div class="more-menu-grid">
          <a href="laporan.php" class="more-menu-item">
            <span class="more-menu-title">Laporan Penjualan</span>
            <span class="more-menu-sub">Omset, profit &amp; ekspor CSV/Excel</span>
          </a>
          <?php if ($isOwner): ?>
          <a href="barang_masuk.php" class="more-menu-item">
            <span class="more-menu-title">Barang Masuk / Restok</span>
            <span class="more-menu-sub">Catat stok masuk dari supplier</span>
          </a>
          <?php endif; ?>
          <a href="riwayat_stok.php" class="more-menu-item">
            <span class="more-menu-title">Riwayat Stok</span>
            <span class="more-menu-sub">Log keluar masuk stok</span>
          </a>
          <a href="pengaturan.php" class="more-menu-item">
            <span class="more-menu-title">Pengaturan Toko</span>
            <span class="more-menu-sub">Profil toko, jam buka &amp; cadangan</span>
          </a>
          <?php if ($isOwner): ?>
          <a href="backend/tambah_kasir.php" class="more-menu-item">
            <span class="more-menu-title">Tambah Akun Kasir</span>
            <span class="more-menu-sub">Daftarkan staf kasir baru</span>
          </a>
          <?php endif; ?>
        </div>
        <form method="post" action="backend/logout.php" style="margin-top: 14px;">
          <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
          <button type="submit" class="btn-logout-sheet">Keluar dari Akun</button>
        </form>
      </div>
    </div>
    <script>
    (function(){
      var btn = document.getElementById('btnMoreMenu');
      var modal = document.getElementById('moreMenuModal');
      var closeBtn = document.getElementById('btnCloseMoreMenu');
      if (!btn || !modal) return;
      btn.addEventListener('click', function(){ modal.hidden = false; });
      if (closeBtn) closeBtn.addEventListener('click', function(){ modal.hidden = true; });
      modal.addEventListener('click', function(e){ if (e.target === modal) modal.hidden = true; });
    })();
    </script>
    <?php
}