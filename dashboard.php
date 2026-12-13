<?php
require_once __DIR__ . '/backend/auth.php';
require_login();
$user = current_user();
$isOwner = ($user['role'] ?? '') === 'owner';

// Statistik singkat untuk dashboard
$totalBarang = 0;
$stokMenipis = 0;
try {
    $totalBarang = (int)db()->query("SELECT COUNT(*) FROM barang")->fetchColumn();
    $stokMenipis = (int)db()->query('SELECT COUNT(*) FROM barang WHERE stok <= ' . STOK_MINIMUM_DEFAULT)->fetchColumn();
} catch (Exception $e) {
    // Tabel barang belum di-query
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Dashboard Kasir - Amanah Store</title>

  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">

  <link rel="stylesheet" href="css/global.css">
  <link rel="stylesheet" href="css/dashboard.css">
  <link rel="stylesheet" href="css/prototype-admin.css">
</head>
<body>

<div class="app-container prototype-admin">
  <!-- Top Header -->
  <header class="main-header">
    <div class="header-left">
      <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" style="color: var(--primary);" aria-hidden="true">
        <path d="m2 7 4.41-4.41A2 2 0 0 1 7.83 2h8.34a2 2 0 0 1 1.42.59L22 7"/>
        <path d="M4 12v8a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2v-8"/>
        <path d="M15 22v-4a2 2 0 0 1-2-2h-2a2 2 0 0 1-2 2v4"/>
        <path d="M2 7h20"/>
        <path d="M22 7v3a2 2 0 0 1-2 2 2.4 2.4 0 0 1-1.5-.6 2.4 2.4 0 0 1-3 0 2.4 2.4 0 0 1-3 0 2.4 2.4 0 0 1-3 0 2.4 2.4 0 0 1-3 0 2 2 0 0 1-2-2V7"/>
      </svg>
      <span class="header-brand-title">Amanah Store</span>
    </div>
    <div class="header-right">
      <span class="pill-badge open"><span class="dot"></span><span>Online</span></span>
    </div>
  </header>

  <main class="content-body">
    <!-- Welcome Card -->
    <section class="welcome-card">
      <div>
        <div class="welcome-date">MENU OPERASIONAL TOKO</div>
        <h1 class="welcome-name">Halo, <?= e($user['nama']) ?>! 👋</h1>
      </div>
      <div class="pill-badge yellow"><?= e($user['role']) ?></div>
    </section>

    <!-- Statistik Ringkas -->
    <section class="dashboard-stats-grid" aria-label="Statistik ringkas">
      <div class="stat-card">
        <div>
          <div class="stat-card-title">Total Barang</div>
          <div class="stat-card-val"><?= number_format($totalBarang, 0, ',', '.') ?> <small>Produk</small></div>
        </div>
        <div class="stat-card-footer">
          <span>Jenis barang terdaftar</span>
        </div>
      </div>

      <div class="stat-card">
        <div>
          <div class="stat-card-title">Stok Kritis</div>
          <div class="stat-card-val <?= $stokMenipis > 0 ? 'text-danger-warning' : '' ?>">
            <?= number_format($stokMenipis, 0, ',', '.') ?> <small>Item</small>
          </div>
        </div>
        <div class="stat-card-footer <?= $stokMenipis > 0 ? 'text-danger-warning' : '' ?>">
          <span>Stok &le; <?= STOK_MINIMUM_DEFAULT ?> perlu dicek</span>
        </div>
      </div>
    </section>

    <!-- Fitur CRUD Barang & Aksi Operasional -->
    <section class="card">
      <div class="card-header-row">
        <h2 class="section-title-bold">Aksi Cepat</h2>
        <span class="section-subtitle-muted">CRUD Barang</span>
      </div>
      <div class="quick-actions-grid prototype-admin-actions" style="margin-top: 8px;">
        <a href="barang.php" class="quick-action-btn active-dark">
          <div class="action-icon-circle" aria-hidden="true">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2">
              <path d="M21 16V8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4a2 2 0 0 0-1 1.73v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4a2 2 0 0 0 1-1.73Z"/>
              <polyline points="3.27 6.96 12 12.01 20.73 6.96"/>
              <line x1="12" y1="22.08" x2="12" y2="12"/>
            </svg>
          </div>
          <span class="action-btn-label"><?= $isOwner ? 'Kelola<br>Barang' : 'Lihat<br>Katalog' ?></span>
        </a>

        <?php if ($isOwner) : ?>
          <a href="tambah_barang.php" class="quick-action-btn">
            <div class="action-icon-circle" aria-hidden="true">
              <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5">
                <rect x="3" y="3" width="18" height="18" rx="2"/>
                <line x1="12" y1="8" x2="12" y2="16"/>
                <line x1="8" y1="12" x2="16" y2="12"/>
              </svg>
            </div>
            <span class="action-btn-label">Tambah<br>Barang</span>
          </a>

          <a href="backend/tambah_kasir.php" class="quick-action-btn">
            <div class="action-icon-circle" aria-hidden="true">
              <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2">
                <path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/>
                <circle cx="9" cy="7" r="4"/>
                <path d="M19 8v6M22 11h-6"/>
              </svg>
            </div>
            <span class="action-btn-label">Kelola<br>Kasir</span>
          </a>
        <?php endif; ?>
      </div>
      <p class="muted-text" style="margin-top: 12px;">
        Katalog menampilkan data barang; <?= $isOwner ? 'Owner dapat menambah, mengedit, dan menghapus barang.' : 'Kasir dapat melihat katalog dan stok.' ?>
      </p>
    </section>

    <!-- Tombol Logout -->
    <section class="card logout-card">
      <div>
        <h2 class="section-title-bold">Keluar dari Sistem</h2>
        <p class="muted-text">Akhiri sesi kasir dengan aman.</p>
      </div>
      <form method="post" action="backend/logout.php" class="logout-form">
        <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
        <button type="submit" class="btn-danger">🚪 Keluar</button>
      </form>
    </section>
  </main>
</div>

</body>
</html>
