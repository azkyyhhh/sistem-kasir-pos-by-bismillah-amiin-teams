<?php
require_once __DIR__ . '/backend/auth.php';
require_once __DIR__ . '/backend/helpers.php';
require_once __DIR__ . '/backend/layout.php';
require_role('owner');

$pdo = db();
$barangId = (int)($_GET['barang_id'] ?? $_POST['barang_id'] ?? 0);
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $qty = (int)($_POST['qty'] ?? 0);
    $hargaBeliBaru = trim($_POST['harga_beli'] ?? '');
    $supplier = trim($_POST['supplier'] ?? '');
    $catatan = trim($_POST['catatan'] ?? '');

    if (!csrf_check()) {
        $error = 'Sesi tidak valid, silakan muat ulang halaman.';
    } elseif ($barangId <= 0) {
        $error = 'Pilih barang yang akan direstok.';
    } elseif ($qty <= 0) {
        $error = 'Jumlah barang masuk harus lebih dari 0.';
    } else {
        try {
            $pdo->beginTransaction();
            $st = $pdo->prepare('SELECT id, nama_barang, nama, stok, harga_beli FROM barang WHERE id = ? FOR UPDATE');
            $st->execute([$barangId]);
            $row = $st->fetch();
            if (!$row) {
                $pdo->rollBack();
                $error = 'Barang tidak ditemukan.';
            } else {
                $stokSebelum = (float)$row['stok'];
                $stokSesudah = $stokSebelum + $qty;
                $hb = $hargaBeliBaru !== '' ? parse_money($hargaBeliBaru) : (float)$row['harga_beli'];
                if ($hb < 0) $hb = (float)$row['harga_beli'];

                $up = $pdo->prepare('UPDATE barang SET stok = ?, harga_beli = ? WHERE id = ?');
                $up->execute([$stokSesudah, $hb, $barangId]);

                if (table_exists('barang_masuk')) {
                    $insBm = $pdo->prepare(
                        'INSERT INTO barang_masuk (barang_id, user_id, qty, harga_beli, supplier, catatan) VALUES (?, ?, ?, ?, ?, ?)'
                    );
                    $insBm->execute([$barangId, (int)current_user()['id'], $qty, $hb, $supplier !== '' ? $supplier : null, $catatan !== '' ? $catatan : null]);
                }

                log_riwayat_stok(
                    $barangId,
                    (int)current_user()['id'],
                    'masuk',
                    (float)$qty,
                    $stokSebelum,
                    $stokSesudah,
                    'Barang masuk' . ($supplier !== '' ? ' (' . $supplier . ')' : '')
                );

                $pdo->commit();
                header('Location: barang.php?pesan=berhasil_restok');
                exit;
            }
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            $error = 'Gagal mencatat barang masuk.';
        }
    }
}

$daftarBarang = $pdo->query(
    "SELECT id, kode_barang, kode, nama_barang, nama, stok, stok_minimum, satuan, harga_beli
     FROM barang WHERE is_aktif = true
     ORDER BY stok ASC, COALESCE(nama_barang, nama) ASC"
)->fetchAll();

$selected = null;
foreach ($daftarBarang as $b) {
    if ((int)$b['id'] === $barangId) { $selected = $b; break; }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Barang Masuk / Restok - Amanah Store</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="css/global.css">
  <link rel="stylesheet" href="css/pos-ui.css">
  <link rel="stylesheet" href="css/responsive.css">
</head>
<body class="page-barang-masuk">
<div class="app-shell">
  <header class="top-bar">
    <div class="top-bar-left">
      <a href="barang.php" class="icon-btn" aria-label="Kembali">&larr;</a>
      <div>
        <div class="top-bar-title">Barang Masuk / Restok</div>
        <div class="top-bar-sub">Tambah stok barang dari supplier</div>
      </div>
    </div>
  </header>

  <main class="page-body">
    <?php if ($error !== ''): ?>
      <div class="alert-box alert-err"><?= e($error) ?></div>
    <?php endif; ?>

    <form method="post" action="" class="ui-card">
      <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">

      <div class="f-group">
        <label class="f-label" for="barang_id">Pilih Barang *</label>
        <select class="f-select" id="barang_id" name="barang_id" required>
          <option value="">-- Pilih Barang --</option>
          <?php foreach ($daftarBarang as $b):
            $nm = $b['nama_barang'] ?: $b['nama'];
            $kd = $b['kode_barang'] ?: $b['kode'];
          ?>
            <option value="<?= (int)$b['id'] ?>" <?= (int)$b['id'] === $barangId ? 'selected' : '' ?>>
              <?= e($nm) ?> (<?= e($kd) ?> &bull; Sisa <?= (float)$b['stok'] ?> <?= e($b['satuan']) ?>)
            </option>
          <?php endforeach; ?>
        </select>
      </div>

      <div style="display:grid;grid-template-columns:1fr 1fr;gap:10px;">
        <div class="f-group">
          <label class="f-label" for="qty">Jumlah Masuk *</label>
          <input class="f-input" id="qty" name="qty" type="number" min="1" value="10" required>
        </div>
        <div class="f-group">
          <label class="f-label" for="harga_beli">Harga Beli Baru (Rp)</label>
          <input class="f-input" id="harga_beli" name="harga_beli" type="number" min="0" step="any" value="<?= $selected ? e((string)$selected['harga_beli']) : '' ?>" placeholder="Opsional">
        </div>
      </div>

      <div class="f-group">
        <label class="f-label" for="supplier">Supplier (Opsional)</label>
        <input class="f-input" id="supplier" name="supplier" placeholder="Contoh: Agen Sembako Jaya">
      </div>

      <div class="f-group">
        <label class="f-label" for="catatan">Catatan</label>
        <input class="f-input" id="catatan" name="catatan" placeholder="No. faktur atau keterangan">
      </div>

      <button type="submit" class="btn-primary">Simpan Barang Masuk</button>
    </form>
  </main>

  <?php render_bottom_nav('stok', true); ?>
</div>
</body>
</html>