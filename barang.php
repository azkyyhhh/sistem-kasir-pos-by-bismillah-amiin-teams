<?php
require_once __DIR__ . '/backend/auth.php';
require_once __DIR__ . '/backend/helpers.php';
require_once __DIR__ . '/backend/layout.php';
require_login();

$u = current_user();
$isOwner = ($u['role'] ?? '') === 'owner';
$pdo = db();

$cari       = trim($_GET['cari'] ?? '');
$kategoriId = (int)($_GET['kategori_id'] ?? 0);
$kategoriTx = trim($_GET['kategori'] ?? '');
$status     = $_GET['status'] ?? 'all';
if (!in_array($status, ['all', 'menipis', 'habis'], true)) {
    $status = 'all';
}
$sort = $_GET['sort'] ?? 'terbaru';
if (!in_array($sort, ['terbaru', 'stok_asc', 'nama_asc', 'harga_desc'], true)) {
    $sort = 'terbaru';
}

// Ringkasan global barang aktif
$summary = $pdo->query(
    "SELECT
        COUNT(*) AS total,
        COUNT(*) FILTER (WHERE stok > 0 AND stok <= (CASE WHEN stok_minimum > 0 THEN stok_minimum ELSE 5 END)) AS menipis,
        COUNT(*) FILTER (WHERE stok <= 0) AS habis
     FROM barang WHERE is_aktif = true"
)->fetch();
$totalAktif = (int)($summary['total'] ?? 0);
$totalMenipis = (int)($summary['menipis'] ?? 0);
$totalHabis = (int)($summary['habis'] ?? 0);

// Daftar kategori + jumlah produk
$kategoriList = $pdo->query(
    "SELECT k.id, k.nama, COUNT(b.id) AS jml
     FROM kategori k
     LEFT JOIN barang b ON b.kategori_id = k.id AND b.is_aktif = true
     GROUP BY k.id, k.nama
     ORDER BY k.nama ASC"
)->fetchAll();

// Query produk sesuai filter
$sql = "SELECT b.*, COALESCE(k.nama, b.kategori, 'Umum') AS nama_kategori
        FROM barang b
        LEFT JOIN kategori k ON k.id = b.kategori_id
        WHERE b.is_aktif = true";
$params = [];

if ($cari !== '') {
    $sql .= " AND (
        COALESCE(b.kode_barang, b.kode, '') ILIKE ?
        OR COALESCE(b.barcode, '') ILIKE ?
        OR COALESCE(b.nama_barang, b.nama, '') ILIKE ?
        OR COALESCE(b.merek, '') ILIKE ?
    )";
    $like = '%' . $cari . '%';
    array_push($params, $like, $like, $like, $like);
}

if ($kategoriId > 0) {
    $sql .= " AND b.kategori_id = ?";
    $params[] = $kategoriId;
} elseif ($kategoriTx !== '') {
    $sql .= " AND COALESCE(k.nama, b.kategori) = ?";
    $params[] = $kategoriTx;
}

if ($status === 'menipis') {
    $sql .= " AND b.stok > 0 AND b.stok <= (CASE WHEN b.stok_minimum > 0 THEN b.stok_minimum ELSE 5 END)";
} elseif ($status === 'habis') {
    $sql .= " AND b.stok <= 0";
}

if ($sort === 'stok_asc') {
    $sql .= " ORDER BY b.stok ASC, b.id DESC";
} elseif ($sort === 'nama_asc') {
    $sql .= " ORDER BY COALESCE(b.nama_barang, b.nama) ASC";
} elseif ($sort === 'harga_desc') {
    $sql .= " ORDER BY b.harga_jual DESC";
} else {
    $sql .= " ORDER BY b.id DESC";
}

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$daftar_barang = $stmt->fetchAll();

$pesan = '';
$tipe_pesan = 'ok';
if (isset($_GET['pesan'])) {
    if ($_GET['pesan'] === 'berhasil_tambah') $pesan = 'Barang baru berhasil ditambahkan!';
    elseif ($_GET['pesan'] === 'berhasil_ubah') $pesan = 'Data barang berhasil diperbarui!';
    elseif ($_GET['pesan'] === 'berhasil_hapus') $pesan = 'Data barang berhasil dihapus!';
    elseif ($_GET['pesan'] === 'berhasil_restok') $pesan = 'Stok barang masuk berhasil dicatat!';
}
if (isset($_GET['error'])) {
    $tipe_pesan = 'err';
    if ($_GET['error'] === 'tidak_ditemukan') $pesan = 'Data barang tidak ditemukan.';
    elseif ($_GET['error'] === 'akses_ditolak') $pesan = 'Aksi ditolak: hanya Owner yang berhak.';
    else $pesan = 'Terjadi kesalahan sistem.';
}

function build_stok_url(array $overrides = []): string {
    $q = array_merge([
        'cari' => $_GET['cari'] ?? '',
        'kategori_id' => $_GET['kategori_id'] ?? '',
        'status' => $_GET['status'] ?? 'all',
        'sort' => $_GET['sort'] ?? 'terbaru',
    ], $overrides);
    $q = array_filter($q, fn($v) => $v !== '' && $v !== null && $v !== 'all' && $v !== 0);
    return 'barang.php' . ($q ? '?' . http_build_query($q) : '');
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Data Barang - Amanah Store</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="css/global.css">
  <link rel="stylesheet" href="css/pos-ui.css">
  <link rel="stylesheet" href="css/responsive.css">
</head>
<body class="page-stok">
<div class="app-shell app-shell-wide">
  <header class="top-bar">
    <div class="top-bar-left">
      <div class="icon-btn" style="background:var(--primary-light);color:var(--primary-dark);" aria-hidden="true">
        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2">
          <path d="M21 16V8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4a2 2 0 0 0-1 1.73v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4a2 2 0 0 0 1-1.73Z"/>
        </svg>
      </div>
      <div>
        <div class="top-bar-title">Data Barang</div>
        <div class="top-bar-sub">Total <?= number_format($totalAktif, 0, ',', '.') ?> Produk terdaftar</div>
      </div>
    </div>
    <div class="top-bar-actions">
      <?php if ($isOwner): ?>
        <a href="barang_masuk.php" class="icon-btn" title="Barang Masuk" aria-label="Barang Masuk">
          <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" y1="15" x2="12" y2="3"/></svg>
        </a>
        <a href="tambah_barang.php" class="icon-btn primary" title="Tambah Barang" aria-label="Tambah Barang">
          <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
        </a>
      <?php endif; ?>
    </div>
  </header>

  <main class="page-body">
    <?php if ($pesan !== ''): ?>
      <div class="alert-box <?= $tipe_pesan === 'err' ? 'alert-err' : 'alert-ok' ?>"><?= e($pesan) ?></div>
    <?php endif; ?>

    <!-- 3-Col Status Summary -->
    <section class="stats-3" aria-label="Ringkasan Stok">
      <a href="<?= e(build_stok_url(['status' => 'all'])) ?>" class="stat-box <?= $status === 'all' ? 'active-filter' : '' ?>">
        <div class="stat-label">TOTAL</div>
        <div class="stat-val"><?= number_format($totalAktif, 0, ',', '.') ?></div>
        <div class="stat-sub">Item Aktif</div>
      </a>
      <a href="<?= e(build_stok_url(['status' => 'menipis'])) ?>" class="stat-box <?= $status === 'menipis' ? 'active-filter' : '' ?>">
        <div class="stat-label" style="color:var(--primary);">MENIPIS</div>
        <div class="stat-val" style="color:var(--primary);"><?= number_format($totalMenipis, 0, ',', '.') ?></div>
        <div class="stat-sub">Perlu Restok</div>
      </a>
      <a href="<?= e(build_stok_url(['status' => 'habis'])) ?>" class="stat-box <?= $status === 'habis' ? 'active-filter' : '' ?>">
        <div class="stat-label" style="color:var(--accent-red);">HABIS</div>
        <div class="stat-val" style="color:var(--accent-red);"><?= number_format($totalHabis, 0, ',', '.') ?></div>
        <div class="stat-sub">Segera Order</div>
      </a>
    </section>

    <!-- Search -->
    <form method="get" action="barang.php" class="search-box">
      <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="color:var(--text-muted);flex-shrink:0;">
        <circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/>
      </svg>
      <input type="text" name="cari" value="<?= e($cari) ?>" placeholder="Cari nama barang atau barcode...">
      <?php if ($kategoriId > 0): ?><input type="hidden" name="kategori_id" value="<?= $kategoriId ?>"><?php endif; ?>
      <?php if ($status !== 'all'): ?><input type="hidden" name="status" value="<?= e($status) ?>"><?php endif; ?>
      <?php if ($sort !== 'terbaru'): ?><input type="hidden" name="sort" value="<?= e($sort) ?>"><?php endif; ?>
      <?php if ($cari !== ''): ?>
        <a href="<?= e(build_stok_url(['cari' => ''])) ?>" style="font-size:12px;color:var(--text-muted);text-decoration:none;font-weight:700;">Reset</a>
      <?php endif; ?>
    </form>

    <!-- Category Pills -->
    <div class="chip-row" aria-label="Filter Kategori">
      <a href="<?= e(build_stok_url(['kategori_id' => 0])) ?>" class="chip <?= $kategoriId === 0 ? 'active' : '' ?>">
        Semua (<?= $totalAktif ?>)
      </a>
      <?php foreach ($kategoriList as $kat): ?>
        <a href="<?= e(build_stok_url(['kategori_id' => (int)$kat['id']])) ?>" class="chip <?= $kategoriId === (int)$kat['id'] ? 'active' : '' ?>">
          <?= e($kat['nama']) ?> (<?= (int)$kat['jml'] ?>)
        </a>
      <?php endforeach; ?>
    </div>

    <!-- Catalog Header + Sort -->
    <div style="display:flex;align-items:center;justify-content:space-between;gap:8px;">
      <span style="font-size:11px;font-weight:800;color:var(--text-muted);letter-spacing:.4px;">KATALOG PRODUK</span>
      <form method="get" action="barang.php" style="margin:0;">
        <?php if ($cari !== ''): ?><input type="hidden" name="cari" value="<?= e($cari) ?>"><?php endif; ?>
        <?php if ($kategoriId > 0): ?><input type="hidden" name="kategori_id" value="<?= $kategoriId ?>"><?php endif; ?>
        <?php if ($status !== 'all'): ?><input type="hidden" name="status" value="<?= e($status) ?>"><?php endif; ?>
        <select name="sort" onchange="this.form.submit()" style="border:0;background:transparent;font-size:12px;font-weight:700;color:var(--primary);cursor:pointer;font-family:inherit;">
          <option value="terbaru" <?= $sort === 'terbaru' ? 'selected' : '' ?>>Stok Terbaru</option>
          <option value="stok_asc" <?= $sort === 'stok_asc' ? 'selected' : '' ?>>Stok Terendah</option>
          <option value="nama_asc" <?= $sort === 'nama_asc' ? 'selected' : '' ?>>Nama A-Z</option>
          <option value="harga_desc" <?= $sort === 'harga_desc' ? 'selected' : '' ?>>Harga Tertinggi</option>
        </select>
      </form>
    </div>

    <!-- 2-Col Product Grid -->
    <?php if (empty($daftar_barang)): ?>
      <div class="ui-card" style="text-align:center;padding:28px 16px;">
        <p style="font-weight:700;color:var(--text-body);">Tidak ada produk yang cocok dengan filter.</p>
        <a href="barang.php" class="mini-link" style="display:inline-block;margin-top:8px;">Tampilkan semua barang</a>
      </div>
    <?php else: ?>
      <section class="prod-grid" aria-label="Katalog Produk">
        <?php foreach ($daftar_barang as $b):
          $nm = $b['nama_barang'] ?: $b['nama'];
          $kd = $b['kode_barang'] ?: $b['kode'];
          $stk = (float)$b['stok'];
          $minStk = (float)$b['stok_minimum'] > 0 ? (float)$b['stok_minimum'] : 5;
          $isHabis = $stk <= 0;
          $isTipis = !$isHabis && $stk <= $minStk;
          $badgeClass = $isHabis ? 'out' : ($isTipis ? 'low' : '');
          $badgeText = $isHabis ? 'Habis (0)' : ($isTipis ? 'Sisa ' . $stk . ' ' . $b['satuan'] : 'Stok ' . $stk . ' ' . $b['satuan']);
          $margin = (float)$b['harga_jual'] - (float)$b['harga_beli'];
        ?>
          <article class="prod-card">
            <div class="prod-thumb">
              <?php if (!empty($b['foto']) && file_exists(__DIR__ . '/' . $b['foto'])): ?>
                <img src="<?= e($b['foto']) ?>" alt="<?= e($nm) ?>" loading="lazy">
              <?php else: ?>
                <span class="prod-thumb-initials"><?= e(inisial_barang($nm)) ?></span>
              <?php endif; ?>
              <span class="prod-badge-tl <?= $badgeClass ?>"><?= e($badgeText) ?></span>
            </div>
            <div class="prod-body">
              <div class="prod-name"><?= e($nm) ?></div>
              <div class="prod-meta">
                <?= e($kd) ?> &bull; <?= e($b['nama_kategori']) ?>
                <?= !empty($b['merek']) ? ' &bull; ' . e($b['merek']) : '' ?>
              </div>
              <div class="prod-price-row">
                <span class="prod-price" style="<?= $isHabis ? 'color:var(--accent-red);' : '' ?>"><?= e(rupiah($b['harga_jual'])) ?></span>
                <?php if ($isOwner): ?>
                  <span class="prod-margin">+<?= e(rupiah_singkat($margin)) ?></span>
                <?php endif; ?>
              </div>
              <div class="prod-foot">
                <span>
                  <?php if ($isOwner): ?>
                    Beli: <?= e(rupiah_singkat($b['harga_beli'])) ?>
                  <?php else: ?>
                    Satuan: <?= e($b['satuan']) ?>
                  <?php endif; ?>
                </span>
                <?php if ($isOwner): ?>
                  <div class="prod-actions">
                    <?php if ($isHabis || $isTipis): ?>
                      <a href="barang_masuk.php?barang_id=<?= (int)$b['id'] ?>" class="mini-link" style="color:var(--accent-red);">Restok</a>
                    <?php endif; ?>
                    <a href="edit_barang.php?id=<?= (int)$b['id'] ?>" class="mini-link">Edit</a>
                    <form method="post" action="backend/hapus_barang.php" onsubmit="return confirm('Hapus barang <?= e($nm) ?>?');" style="margin:0;">
                      <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
                      <input type="hidden" name="id" value="<?= (int)$b['id'] ?>">
                      <button type="submit" class="mini-danger">Hapus</button>
                    </form>
                  </div>
                <?php endif; ?>
              </div>
            </div>
          </article>
        <?php endforeach; ?>
      </section>
      <p style="text-align:center;font-size:12px;color:var(--text-muted);margin-top:4px;">
        Menampilkan <?= count($daftar_barang) ?> dari <?= $totalAktif ?> barang
      </p>
    <?php endif; ?>

    <?php if ($isOwner): ?>
      <a href="tambah_barang.php" class="btn-primary" style="margin-top:4px;">+ Tambah Barang Baru</a>
    <?php endif; ?>
  </main>

  <?php render_bottom_nav('stok', $isOwner); ?>
</div>
</body>
</html>