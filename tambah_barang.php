<?php
require_once __DIR__ . '/backend/auth.php';
require_role('owner'); // Khusus Owner yang berhak menambah barang

$pesan = '';
$error = '';

$kode_barang = 'BRG-' . strtoupper(substr(uniqid(), -5));
$nama_barang = '';
$kategori_id = '';
$satuan      = 'pcs';
$harga_beli  = '';
$harga_jual  = '';
$stok        = '0';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $kode_barang = trim($_POST['kode_barang'] ?? '');
    $nama_barang = trim($_POST['nama_barang'] ?? '');
    $kategori_id = (int)($_POST['kategori_id'] ?? 0);
    $satuan      = trim($_POST['satuan'] ?? 'pcs');
    if ($satuan === '') { $satuan = 'pcs'; }
    $harga_beli  = trim($_POST['harga_beli'] ?? '0');
    $harga_jual  = trim($_POST['harga_jual'] ?? '0');
    $stok        = trim($_POST['stok'] ?? '0');

    // Parsing angka aman (tidak membuang digit desimal)
    $harga_beli_clean = parse_money($harga_beli);
    $harga_jual_clean = parse_money($harga_jual);
    $stok_clean       = (int)$stok;

    if (!csrf_check()) {
        $error = 'Sesi tidak valid, silakan muat ulang halaman.';
    } elseif ($kode_barang === '' || $nama_barang === '') {
        $error = 'Kode barang dan nama barang wajib diisi.';
    } elseif ($harga_beli_clean < 0 || $harga_jual_clean < 0 || $stok_clean < 0) {
        $error = 'Harga dan stok tidak boleh bernilai negatif.';
    } elseif (!in_array($satuan, SATUAN_OPTIONS, true)) {
        $error = 'Satuan tidak valid. Pilih satuan yang tersedia.';
    } elseif ($kategori_id <= 0) {
        $error = 'Kategori wajib dipilih.';
    } else {
        try {
            // kategori_id wajib merujuk baris di tabel kategori (FK barang_kategori_id_fkey)
            $katStmt = db()->prepare('SELECT id, nama FROM kategori WHERE id = ? LIMIT 1');
            $katStmt->execute([$kategori_id]);
            $kategoriRow = $katStmt->fetch();

            if (!$kategoriRow) {
                $error = 'Kategori tidak valid. Pilih kategori yang tersedia.';
            } else {
                $stmt = db()->prepare(
                    'INSERT INTO barang (kategori_id, kode_barang, nama_barang, kategori, harga_beli, harga_jual, stok, satuan)
                     VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
                );
                $stmt->execute([
                    $kategori_id,
                    $kode_barang,
                    $nama_barang,
                    $kategoriRow['nama'],
                    $harga_beli_clean,
                    $harga_jual_clean,
                    $stok_clean,
                    $satuan
                ]);

                header('Location: barang.php?pesan=berhasil_tambah');
                exit;
            }
        } catch (PDOException $ex) {
            $code = (string)$ex->getCode();
            if ($code === '23505' || $code === '23000') {
                $error = 'Kode barang "' . e($kode_barang) . '" sudah ada. Gunakan kode lain.';
            } elseif ($code === '23502') {
                $error = 'Gagal menyimpan barang: ada kolom wajib yang kosong (' . $ex->getMessage() . ')';
            } elseif ($code === '22P02') {
                $error = 'Gagal menyimpan barang: nilai tidak valid (' . $ex->getMessage() . ')';
            } else {
                $error = 'Gagal menyimpan barang: ' . $ex->getMessage();
            }
        }
    }
}

// Daftar kategori untuk dropdown (tabel kategori: id, nama)
try {
    $kategoriOptions = db()->query('SELECT id, nama FROM kategori ORDER BY nama ASC')->fetchAll();
} catch (PDOException $e) {
    $kategoriOptions = [];
}

// Daftar satuan untuk dropdown (menyamai enum satuan_barang di database)
$satuanOptions = SATUAN_OPTIONS;
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Tambah Barang Baru - Amanah Store</title>

  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">

  <link rel="stylesheet" href="css/global.css">
  <link rel="stylesheet" href="css/tambah-barang.css">
  <link rel="stylesheet" href="css/prototype-admin.css">
</head>
<body>

<div class="app-container prototype-admin prototype-admin-form">
  <!-- Top Header -->
  <header class="main-header">
    <div class="header-left">
      <a href="barang.php" class="header-back-btn" aria-label="Kembali">
        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" aria-hidden="true">
          <line x1="19" y1="12" x2="5" y2="12"/>
          <polyline points="12 19 5 12 12 5"/>
        </svg>
      </a>
      <div class="header-title-group">
        <h1>Tambah Barang Baru</h1>
        <p>Lengkapi data produk untuk kasir</p>
      </div>
    </div>
  </header>

  <main class="content-body">
    <section class="info-notification-banner">
      <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" style="flex-shrink: 0;" aria-hidden="true">
        <circle cx="12" cy="12" r="10"/>
        <line x1="12" y1="16" x2="12" y2="12"/>
        <line x1="12" y1="8" x2="12.01" y2="8"/>
      </svg>
      <span>Lengkapi data produk untuk kasir dan kontrol stok</span>
    </section>

    <?php if ($error): ?>
      <div class="alert alert-err" role="alert"><?= e($error) ?></div>
    <?php endif; ?>

    <section class="card">
      <form method="post" action="tambah_barang.php" class="form-stack">
        <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">

        <div class="card-title-with-icon">
          <div class="header-icon-box" style="width: 28px; height: 28px; border-radius: 8px;" aria-hidden="true">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2">
              <path d="M21 16V8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4a2 2 0 0 0-1 1.73v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4a2 2 0 0 0 1-1.73Z"/>
            </svg>
          </div>
          <span>Informasi Barang</span>
        </div>

        <div class="form-group">
          <label class="form-label" for="kode_barang">Kode Barang / Barcode</label>
          <div class="input-addon">
            <input type="text" id="kode_barang" name="kode_barang" value="<?= e($kode_barang) ?>" required placeholder="Contoh: BRG-001">
            <button type="button" class="btn-gen" onclick="generateCode()">Auto</button>
          </div>
        </div>

        <div class="form-group">
          <label class="form-label" for="nama_barang">Nama Barang / Produk</label>
          <input type="text" id="nama_barang" name="nama_barang" value="<?= e($nama_barang) ?>" required placeholder="Contoh: Beras Ramos 5kg">
        </div>

        <div class="form-row">
          <div class="form-group">
            <label class="form-label" for="kategori_id">Kategori</label>
            <select id="kategori_id" name="kategori_id" required>
              <option value="">-- Pilih kategori --</option>
              <?php foreach ($kategoriOptions as $kat): ?>
                <option value="<?= (int)$kat['id'] ?>" <?= (string)$kategori_id === (string)$kat['id'] ? 'selected' : '' ?>><?= e($kat['nama']) ?></option>
              <?php endforeach; ?>
            </select>
            <?php if (empty($kategoriOptions)): ?>
              <small style="color: var(--accent-red);">Belum ada kategori di database.</small>
            <?php endif; ?>
          </div>
          <div class="form-group">
            <label class="form-label" for="satuan">Satuan</label>
            <select id="satuan" name="satuan" required>
              <option value="">-- Pilih satuan --</option>
              <?php foreach ($satuanOptions as $satuanOpt): ?>
                <option value="<?= e($satuanOpt) ?>" <?= $satuan === $satuanOpt ? 'selected' : '' ?>><?= e($satuanOpt) ?></option>
              <?php endforeach; ?>
            </select>
            <?php if (empty($satuanOptions)): ?>
              <small style="color: var(--accent-red);">Belum ada satuan di database.</small>
            <?php endif; ?>
          </div>
        </div>

        <div class="form-row">
          <div class="form-group">
            <label class="form-label" for="harga_beli">Harga Beli / Modal (Rp)</label>
            <input type="number" step="any" min="0" id="harga_beli" name="harga_beli" value="<?= e($harga_beli) ?>" required placeholder="0">
          </div>
          <div class="form-group">
            <label class="form-label" for="harga_jual">Harga Jual (Rp)</label>
            <input type="number" step="any" min="0" id="harga_jual" name="harga_jual" value="<?= e($harga_jual) ?>" required placeholder="0">
          </div>
        </div>

        <div class="form-group">
          <label class="form-label" for="stok">Stok Awal</label>
          <input type="number" min="0" id="stok" name="stok" value="<?= e($stok) ?>" required placeholder="0">
        </div>

        <div class="sticky-bottom-action-bar">
          <a href="barang.php" class="btn-batal">Batal</a>
          <button type="submit" class="btn-primary">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" aria-hidden="true">
              <polyline points="20 6 9 17 4 12"/>
            </svg>
            <span>Simpan Produk</span>
          </button>
        </div>
      </form>
    </section>
  </main>
</div>

<script>
  function generateCode() {
    const rand = Math.floor(1000 + Math.random() * 9000);
    document.getElementById('kode_barang').value = 'BRG-' + rand;
  }
</script>
</body>
</html>
