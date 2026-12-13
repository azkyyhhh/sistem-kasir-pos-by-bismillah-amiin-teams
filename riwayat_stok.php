<?php
require_once __DIR__ . '/backend/auth.php';
require_once __DIR__ . '/backend/helpers.php';
require_once __DIR__ . '/backend/layout.php';
require_login();

$u = current_user();
$isOwner = ($u['role'] ?? '') === 'owner';
$hasRiwayat = table_exists('riwayat_stok');
$rows = [];
if ($hasRiwayat) {
    $rows = db()->query(
        "SELECT r.*, COALESCE(b.nama_barang, b.nama) AS nama_barang, b.satuan, u.nama AS nama_user
         FROM riwayat_stok r
         JOIN barang b ON b.id = r.barang_id
         LEFT JOIN users u ON u.id = r.user_id
         ORDER BY r.created_at DESC, r.id DESC
         LIMIT 100"
    )->fetchAll();
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Riwayat Stok - Amanah Store</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="css/global.css">
  <link rel="stylesheet" href="css/pos-ui.css">
  <link rel="stylesheet" href="css/responsive.css">
</head>
<body class="page-riwayat">
<div class="app-shell">
  <header class="top-bar">
    <div class="top-bar-left">
      <a href="dashboard.php" class="icon-btn" aria-label="Kembali">&larr;</a>
      <div>
        <div class="top-bar-title">Riwayat Perubahan Stok</div>
        <div class="top-bar-sub">Log barang masuk &amp; penjualan</div>
      </div>
    </div>
  </header>

  <main class="page-body">
    <?php if (!$hasRiwayat): ?>
      <div class="alert-box alert-warn">
        Tabel <code>riwayat_stok</code> belum tersedia di database. Jalankan draf migrasi <code>migrations/001_pos_enhancements.sql</code> setelah disetujui untuk mengaktifkan log riwayat stok.
      </div>
    <?php elseif (empty($rows)): ?>
      <div class="ui-card"><p class="ui-card-sub">Belum ada riwayat perubahan stok.</p></div>
    <?php else: ?>
      <div class="riwayat-list" style="display:flex;flex-direction:column;gap:8px;">
        <?php foreach ($rows as $r):
          $plus = (float)$r['qty_perubahan'] >= 0;
        ?>
          <div class="list-row">
            <div>
              <strong style="font-size:13px;"><?= e($r['nama_barang']) ?></strong>
              <div style="font-size:11px;color:var(--text-muted);">
                <?= e(strtoupper($r['jenis'])) ?> &bull; <?= e($r['keterangan'] ?? '-') ?> &bull; <?= e($r['nama_user'] ?? '-') ?>
              </div>
            </div>
            <div style="text-align:right;">
              <strong style="color:<?= $plus ? 'var(--primary)' : 'var(--accent-red)' ?>;">
                <?= $plus ? '+' : '' ?><?= (float)$r['qty_perubahan'] ?> <?= e($r['satuan']) ?>
              </strong>
              <div style="font-size:11px;color:var(--text-muted);"><?= (float)$r['stok_sebelum'] ?> &rarr; <?= (float)$r['stok_sesudah'] ?></div>
            </div>
          </div>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </main>

  <?php render_bottom_nav('lainnya', $isOwner); ?>
</div>
</body>
</html>