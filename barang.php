<?php
require_once __DIR__ . '/backend/auth.php';
require_once __DIR__ . '/backend/barang_query.php';
require_login();

$user = current_user();
$isOwner = ($user['role'] ?? '') === 'owner';

// Parameter pencarian & filter
$filter = barang_filter_input($_GET);
$cari = $filter['cari'];
$kategori = $filter['kategori'];

// Query daftar barang
$query = barang_filter_query($cari, $kategori);
$stmt = db()->prepare($query['sql']);
$stmt->execute($query['params']);
$daftar_barang = $stmt->fetchAll();

// Ambil daftar kategori unik untuk dropdown filter
$semua_kategori = barang_kategori_unik();

// Statistik Ringkas
$statistik = barang_statistik($daftar_barang);
$statTotalItem = $statistik['total_item'];
$statTotalStok = $statistik['total_stok'];
$statTotalAset = $statistik['total_aset'];
$statStokKritis = $statistik['stok_kritis'];

// Pesan notifikasi
$notifikasi = barang_pesan($_GET);
$pesan = $notifikasi['pesan'];
$tipe_pesan = $notifikasi['tipe'];
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Katalog Data Barang - Amanah Store</title>

  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">

  <link rel="stylesheet" href="css/global.css">
  <link rel="stylesheet" href="css/prototype-admin.css">
</head>
<body>
  <div class="app-container prototype-admin prototype-admin-wide">
    <!-- Top Header -->
    <header class="main-header">
      <div class="header-left">
        <div class="header-icon-box" aria-hidden="true">
          <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2">
            <path d="M21 16V8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4a2 2 0 0 0-1 1.73v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4a2 2 0 0 0 1-1.73Z"/>
            <polyline points="3.27 6.96 12 12.01 20.73 6.96"/>
            <line x1="12" y1="22.08" x2="12" y2="12"/>
          </svg>
        </div>
        <div class="header-title-group">
          <h1>Data Barang &amp; Stok</h1>
          <p><?= number_format($statTotalItem, 0, ',', '.') ?> Produk terdaftar &bull; <?= e($user['role']) ?>: <?= e($user['nama']) ?></p>
        </div>
      </div>
      <div class="header-right">
        <a href="dashboard.php" class="btn-secondary">&larr; Dashboard</a>
        <?php if ($isOwner) : ?>
          <a href="tambah_barang.php" class="btn-primary">+ Tambah Barang</a>
        <?php endif; ?>
      </div>
    </header>

    <main class="content-body">
      <!-- Notifikasi -->
      <?php if ($pesan) : ?>
        <div class="alert <?= $tipe_pesan === 'ok' ? 'alert-ok' : 'alert-err' ?>" role="status">
            <?= e($pesan) ?>
        </div>
      <?php endif; ?>

      <!-- Statistik Ringkas -->
      <section class="dashboard-stats-grid" aria-label="Statistik barang">
        <div class="stat-card">
          <div class="stat-card-title">Total Jenis Barang</div>
          <div class="stat-card-val"><?= number_format($statTotalItem, 0, ',', '.') ?> <small>Item</small></div>
          <div class="stat-card-footer">Sesuai filter aktif</div>
        </div>
        <div class="stat-card">
          <div class="stat-card-title">Total Kuantitas Fisik</div>
          <div class="stat-card-val"><?= number_format($statTotalStok, 0, ',', '.') ?> <small>Unit</small></div>
          <div class="stat-card-footer">Total stok sesuai filter</div>
        </div>
        <?php if ($isOwner) : ?>
        <div class="stat-card">
          <div class="stat-card-title">Estimasi Nilai Aset Modal</div>
          <div class="stat-card-val">Rp <?= number_format($statTotalAset, 0, ',', '.') ?></div>
          <div class="stat-card-footer">Harga beli &times; stok</div>
        </div>
        <?php endif; ?>
        <div class="stat-card">
          <div class="stat-card-title">Stok Kritis (&le; 5)</div>
          <div class="stat-card-val <?= $statStokKritis > 0 ? 'text-danger-warning' : '' ?>">
            <?= number_format($statStokKritis, 0, ',', '.') ?> <small>Item</small>
          </div>
          <div class="stat-card-footer">Perlu diperiksa</div>
        </div>
      </section>

      <!-- Filter & Pencarian -->
      <section class="card filter-card" aria-label="Filter data barang">
        <form method="get" action="barang.php" class="search-group">
          <div class="form-group filter-query">
            <label class="form-label" for="cari">Cari barang</label>
            <input
              id="cari"
              type="text"
              name="cari"
              class="search-input"
              placeholder="Cari kode atau nama barang..."
              value="<?= e($cari) ?>"
            >
          </div>
          <div class="form-group filter-select-group">
            <label class="form-label" for="kategori">Kategori</label>
            <select id="kategori" name="kategori" class="filter-select">
              <option value="">-- Semua Kategori --</option>
              <?php foreach ($semua_kategori as $kat) : ?>
                <option value="<?= e($kat) ?>" <?= $kategori === $kat ? 'selected' : '' ?>>
                    <?= e($kat) ?>
                </option>
              <?php endforeach; ?>
            </select>
          </div>
          <button type="submit" class="btn-secondary">Filter</button>
          <?php if ($cari !== '' || $kategori !== '') : ?>
            <a href="barang.php" class="btn-secondary" style="color: var(--accent-red);">Reset</a>
          <?php endif; ?>
        </form>
      </section>

      <!-- Tabel Data Barang -->
      <section class="table-card" aria-label="Tabel data barang">
        <div class="table-responsive">
          <table class="prototype-table">
            <thead>
              <tr>
                <th style="width: 50px;">No</th>
                <th>Kode</th>
                <th>Nama Barang</th>
                <th>Kategori</th>
                <?php if ($isOwner) : ?>
                  <th style="text-align: right;">Harga Beli</th>
                <?php endif; ?>
                <th style="text-align: right;">Harga Jual</th>
                <?php if ($isOwner) : ?>
                  <th style="text-align: right;">Margin</th>
                <?php endif; ?>
                <th style="text-align: center;">Stok</th>
                <th>Satuan</th>
                <?php if ($isOwner) : ?>
                  <th style="text-align: center; width: 140px;">Aksi</th>
                <?php endif; ?>
              </tr>
            </thead>
            <tbody>
              <?php if (empty($daftar_barang)) : ?>
                <tr>
                  <td colspan="<?= $isOwner ? '10' : '7' ?>" class="empty-state">
                    Belum ada data barang yang ditemukan.
                    <?php if ($isOwner) : ?>
                      <br><br>
                      <a href="tambah_barang.php" class="btn-primary btn-sm">+ Tambah Barang Pertama</a>
                    <?php endif; ?>
                  </td>
                </tr>
              <?php else : ?>
                  <?php $no = 1; foreach ($daftar_barang as $row) :
                        $stok = (int)$row['stok'];
                        $stkClass = $stok <= 5 ? 'stock-danger' : ($stok <= 15 ? 'stock-warn' : 'stock-safe');
                        $margin = (float)$row['harga_jual'] - (float)$row['harga_beli'];
                        ?>
                  <tr>
                    <td><?= $no++ ?></td>
                    <td><span class="code-pill"><?= e($row['kode_barang']) ?></span></td>
                    <td><b><?= e($row['nama_barang']) ?></b></td>
                    <td><span class="badge-cat"><?= e($row['kategori']) ?></span></td>
                        <?php if ($isOwner) : ?>
                      <td style="text-align: right; color: var(--text-muted);">
                        Rp <?= number_format($row['harga_beli'], 0, ',', '.') ?>
                      </td>
                        <?php endif; ?>
                    <td style="text-align: right; font-weight: 700; color: var(--primary-dark);">
                      Rp <?= number_format($row['harga_jual'], 0, ',', '.') ?>
                    </td>
                        <?php if ($isOwner) : ?>
                      <td style="text-align: right; font-size: 13px; color: <?= $margin >= 0 ? 'var(--accent-green)' : 'var(--accent-red)' ?>;">
                        +Rp <?= number_format($margin, 0, ',', '.') ?>
                      </td>
                        <?php endif; ?>
                    <td style="text-align: center;">
                      <span class="badge-stock <?= $stkClass ?>">
                        <?= number_format($stok, 0, ',', '.') ?>
                      </span>
                    </td>
                    <td><?= e($row['satuan']) ?></td>
                        <?php if ($isOwner) : ?>
                      <td>
                        <div class="action-group" style="justify-content: center;">
                          <a href="edit_barang.php?id=<?= (int)$row['id'] ?>" class="btn-edit-sm btn-sm">Edit</a>
                          <form method="post" action="backend/hapus_barang.php" onsubmit="return confirm('Apakah Anda yakin ingin menghapus barang \'<?= addslashes(e($row['nama_barang'])) ?>\'?');" style="margin:0;">
                            <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
                            <input type="hidden" name="id" value="<?= (int)$row['id'] ?>">
                            <button type="submit" class="btn-danger-sm btn-sm">Hapus</button>
                          </form>
                        </div>
                      </td>
                        <?php endif; ?>
                  </tr>
                  <?php endforeach; ?>
              <?php endif; ?>
            </tbody>
          </table>
        </div>
      </section>
    </main>
  </div>
</body>
</html>
