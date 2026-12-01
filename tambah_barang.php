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
  
  <style>
    :root {
      --primary: #5d6300;
      --primary-dark: #464a00;
      --primary-light: #eff2af;
      --bg-base: #fcfae4;
      --bg-mid: #faf8de;
      --text-main: #1c1c0f;
      --text-muted: #6b6b55;
      --border: #d5d7c8;
      --card-bg: #ffffff;
      --danger: #a40000;
      --danger-bg: #fde8e8;
    }
    * { box-sizing: border-box; margin: 0; padding: 0; }
    body {
      font-family: 'Plus Jakarta Sans', sans-serif;
      background: linear-gradient(180deg, #f2f4ba 0%, var(--bg-mid) 140px, var(--bg-base) 100%);
      color: var(--text-main);
      min-height: 100vh;
      padding: 30px 16px;
    }
    .form-wrapper {
      max-width: 560px;
      margin: 0 auto;
      background: var(--card-bg);
      border-radius: 20px;
      padding: 28px 24px;
      box-shadow: 0 4px 20px rgba(0,0,0,0.06);
      border: 1px solid #ebeedd;
    }
    .header-box {
      margin-bottom: 22px;
      border-bottom: 1px solid #ecefe0;
      padding-bottom: 14px;
    }
    .header-box h2 {
      font-size: 20px;
      font-weight: 800;
      color: var(--primary-dark);
    }
    .header-box p {
      font-size: 13px;
      color: var(--text-muted);
      margin-top: 4px;
    }
    .form-group {
      margin-bottom: 16px;
    }
    .form-row {
      display: grid;
      grid-template-columns: 1fr 1fr;
      gap: 12px;
    }
    label {
      display: block;
      font-weight: 700;
      font-size: 13px;
      margin-bottom: 6px;
      color: var(--text-main);
    }
    input, select {
      width: 100%;
      padding: 11px 14px;
      border: 1px solid var(--border);
      border-radius: 10px;
      font-size: 14px;
      font-family: inherit;
      background: #fafbf5;
    }
    input:focus, select:focus {
      outline: 2px solid var(--primary);
      background: #fff;
    }
    .input-addon {
      display: flex;
      align-items: center;
      gap: 8px;
    }
    .btn-gen {
      padding: 10px 14px;
      border: 1px solid var(--border);
      background: var(--primary-light);
      color: var(--primary-dark);
      border-radius: 10px;
      font-weight: 700;
      font-size: 13px;
      cursor: pointer;
      white-space: nowrap;
    }
    .btn-submit {
      width: 100%;
      padding: 13px;
      background: var(--primary);
      color: #fff;
      border: none;
      border-radius: 12px;
      font-weight: 800;
      font-size: 15px;
      cursor: pointer;
      margin-top: 10px;
      transition: background 0.15s ease;
    }
    .btn-submit:hover {
      background: var(--primary-dark);
    }
    .back-link {
      display: block;
      text-align: center;
      margin-top: 18px;
      font-size: 14px;
      color: var(--primary);
      font-weight: 700;
      text-decoration: none;
    }
    .back-link:hover {
      text-decoration: underline;
    }
    .err-box {
      background: var(--danger-bg);
      color: var(--danger);
      padding: 12px 14px;
      border-radius: 10px;
      font-size: 13px;
      font-weight: 600;
      margin-bottom: 16px;
      border: 1px solid #f6bebe;
    }

    /* Media Queries Responsif */
    @media (max-width: 480px) {
      body { padding: 18px 12px; }
      .form-wrapper { padding: 20px 14px; }
      .form-row { grid-template-columns: 1fr; }
    }
  </style>
</head>
<body>

  <div class="form-wrapper">
    <div class="header-box">
      <h2>Tambah Data Barang Baru</h2>
      <p>Masukkan rincian informasi produk untuk dimasukkan ke katalog toko.</p>
    </div>

    <?php if ($error): ?>
      <div class="err-box"><?= e($error) ?></div>
    <?php endif; ?>

    <form method="post" action="tambah_barang.php">
      <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">

      <div class="form-group">
        <label>Kode Barang / Barcode</label>
        <div class="input-addon">
          <input type="text" id="kode_barang" name="kode_barang" value="<?= e($kode_barang) ?>" required placeholder="Contoh: BRG-001">
          <button type="button" class="btn-gen" onclick="generateCode()">Auto</button>
        </div>
      </div>

      <div class="form-group">
        <label>Nama Barang / Produk</label>
        <input type="text" name="nama_barang" value="<?= e($nama_barang) ?>" required placeholder="Contoh: Beras Ramos 5kg">
      </div>

      <div class="form-row">
        <div class="form-group">
          <label>Kategori</label>
          <select name="kategori_id" required>
            <option value="">-- Pilih kategori --</option>
            <?php foreach ($kategoriOptions as $kat): ?>
              <option value="<?= (int)$kat['id'] ?>" <?= (string)$kategori_id === (string)$kat['id'] ? 'selected' : '' ?>><?= e($kat['nama']) ?></option>
            <?php endforeach; ?>
          </select>
          <?php if (empty($kategoriOptions)): ?>
            <small style="color:#a40000">Belum ada kategori di database.</small>
          <?php endif; ?>
        </div>
        <div class="form-group">
          <label>Satuan</label>
          <select name="satuan" required>
            <option value="">-- Pilih satuan --</option>
            <?php foreach ($satuanOptions as $satuanOpt): ?>
              <option value="<?= e($satuanOpt) ?>" <?= $satuan === $satuanOpt ? 'selected' : '' ?>><?= e($satuanOpt) ?></option>
            <?php endforeach; ?>
          </select>
          <?php if (empty($satuanOptions)): ?>
            <small style="color:#a40000">Belum ada satuan di database.</small>
          <?php endif; ?>
        </div>
      </div>

      <div class="form-row">
        <div class="form-group">
          <label>Harga Beli / Modal (Rp)</label>
          <input type="number" step="any" min="0" name="harga_beli" value="<?= e($harga_beli) ?>" required placeholder="0">
        </div>
        <div class="form-group">
          <label>Harga Jual (Rp)</label>
          <input type="number" step="any" min="0" name="harga_jual" value="<?= e($harga_jual) ?>" required placeholder="0">
        </div>
      </div>

      <div class="form-group">
        <label>Stok Awal</label>
        <input type="number" min="0" name="stok" value="<?= e($stok) ?>" required placeholder="0">
      </div>

      <button type="submit" class="btn-submit">💾 Simpan Barang</button>
      <a href="barang.php" class="back-link">&larr; Batal &amp; Kembali ke Katalog</a>
    </form>
  </div>

  <script>
    function generateCode() {
      const rand = Math.floor(1000 + Math.random() * 9000);
      document.getElementById('kode_barang').value = 'BRG-' + rand;
    }
  </script>
</body>
</html>
