<?php
require_once __DIR__ . '/backend/auth.php';
require_role('owner'); // Khusus Owner yang berhak mengedit barang

$id = (int)($_GET['id'] ?? 0);
if ($id <= 0) {
    header('Location: barang.php?error=tidak_ditemukan');
    exit;
}

$stmt = db()->prepare('SELECT * FROM barang WHERE id = ? LIMIT 1');
$stmt->execute([$id]);
$barang = $stmt->fetch();

if (!$barang) {
    header('Location: barang.php?error=tidak_ditemukan');
    exit;
}

$error = '';

$kode_barang = $barang['kode_barang'];
$nama_barang = $barang['nama_barang'];
$kategori_id = (string)$barang['kategori_id'];
$satuan      = $barang['satuan'];
$harga_beli  = $barang['harga_beli'];
$harga_jual  = $barang['harga_jual'];
$stok        = $barang['stok'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $kode_barang = trim($_POST['kode_barang'] ?? '');
    $nama_barang = trim($_POST['nama_barang'] ?? '');
    $kategori_id = (int)($_POST['kategori_id'] ?? 0);
    $satuan      = trim($_POST['satuan'] ?? 'pcs');
    if ($satuan === '') { $satuan = 'pcs'; }
    $harga_beli  = trim($_POST['harga_beli'] ?? '0');
    $harga_jual  = trim($_POST['harga_jual'] ?? '0');
    $stok        = trim($_POST['stok'] ?? '0');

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
            // Cek apakah kode barang sudah dipakai oleh ID lain
            $cekKode = db()->prepare('SELECT id FROM barang WHERE kode_barang = ? AND id != ? LIMIT 1');
            $cekKode->execute([$kode_barang, $id]);

            // kategori_id wajib merujuk baris di tabel kategori (FK barang_kategori_id_fkey)
            $katStmt = db()->prepare('SELECT id, nama FROM kategori WHERE id = ? LIMIT 1');
            $katStmt->execute([$kategori_id]);
            $kategoriRow = $katStmt->fetch();

            if ($cekKode->fetch()) {
                $error = 'Kode barang "' . e($kode_barang) . '" sudah digunakan oleh barang lain.';
            } elseif (!$kategoriRow) {
                $error = 'Kategori tidak valid. Pilih kategori yang tersedia.';
            } else {
                $upStmt = db()->prepare(
                    'UPDATE barang
                     SET kategori_id = ?, kode_barang = ?, nama_barang = ?, kategori = ?, harga_beli = ?, harga_jual = ?, stok = ?, satuan = ?
                     WHERE id = ?'
                );
                $upStmt->execute([
                    $kategori_id,
                    $kode_barang,
                    $nama_barang,
                    $kategoriRow['nama'],
                    $harga_beli_clean,
                    $harga_jual_clean,
                    $stok_clean,
                    $satuan,
                    $id
                ]);

                header('Location: barang.php?pesan=berhasil_ubah');
                exit;
            }
        } catch (PDOException $ex) {
            $code = (string)$ex->getCode();
            if ($code === '23505') {
                $error = 'Kode barang "' . e($kode_barang) . '" sudah digunakan oleh barang lain.';
            } elseif ($code === '23502') {
                $error = 'Gagal memperbarui barang: ada kolom wajib yang kosong (' . $ex->getMessage() . ')';
            } elseif ($code === '22P02') {
                $error = 'Gagal memperbarui barang: nilai tidak valid (' . $ex->getMessage() . ')';
            } else {
                $error = 'Gagal memperbarui barang: ' . $ex->getMessage();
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
  <title>Edit Data Barang - Amanah Store</title>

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
        <h1>Edit Data Barang</h1>
        <p>ID Barang: #<?= (int)$barang['id'] ?> &bull; Terakhir diubah: <?= e($barang['updated_at']) ?></p>
      </div>
    </div>
  </header>

  <main class="content-body">
    <?php if ($error): ?>
      <div class="alert alert-err" role="alert"><?= e($error) ?></div>
    <?php endif; ?>

    <section class="card">
      <form method="post" action="edit_barang.php?id=<?= (int)$barang['id'] ?>" class="form-stack">
        <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">

        <div class="card-title-with-icon">
          <div class="header-icon-box" style="width: 28px; height: 28px; border-radius: 8px;" aria-hidden="true">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2">
              <path d="M17 3a2.828 2.828 0 1 1 4 4L7.5 20.5 2 22l1.5-5.5L17 3z"/>
            </svg>
          </div>
          <span>Informasi Barang</span>
        </div>

        <div class="form-group">
          <label class="form-label" for="kode_barang">Kode Barang / Barcode</label>
          <input type="text" id="kode_barang" name="kode_barang" value="<?= e($kode_barang) ?>" required>
        </div>

        <div class="form-group">
          <label class="form-label" for="nama_barang">Nama Barang / Produk</label>
          <input type="text" id="nama_barang" name="nama_barang" value="<?= e($nama_barang) ?>" required>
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
          </div>
          <div class="form-group">
            <label class="form-label" for="satuan">Satuan</label>
            <select id="satuan" name="satuan" required>
              <?php foreach ($satuanOptions as $satuanOpt): ?>
                <option value="<?= e($satuanOpt) ?>" <?= $satuan === $satuanOpt ? 'selected' : '' ?>><?= e($satuanOpt) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
        </div>

        <div class="form-row">
          <div class="form-group">
            <label class="form-label" for="harga_beli">Harga Beli / Modal (Rp)</label>
            <input type="number" step="any" min="0" id="harga_beli" name="harga_beli" value="<?= e((string)$harga_beli) ?>" required>
          </div>
          <div class="form-group">
            <label class="form-label" for="harga_jual">Harga Jual (Rp)</label>
            <input type="number" step="any" min="0" id="harga_jual" name="harga_jual" value="<?= e((string)$harga_jual) ?>" required>
          </div>
        </div>

        <div class="form-group">
          <label class="form-label" for="stok">Stok Tersedia</label>
          <input type="number" min="0" id="stok" name="stok" value="<?= (int)$stok ?>" required>
        </div>

        <div class="sticky-bottom-action-bar">
          <a href="barang.php" class="btn-batal">Batal</a>
          <button type="submit" class="btn-primary">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" aria-hidden="true">
              <polyline points="20 6 9 17 4 12"/>
            </svg>
            <span>Simpan Perubahan</span>
          </button>
        </div>
      </form>
    </section>
  </main>
</div>

</body>
</html>
