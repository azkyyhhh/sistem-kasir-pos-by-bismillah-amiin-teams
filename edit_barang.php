<?php
require_once __DIR__ . '/backend/auth.php';
require_once __DIR__ . '/backend/helpers.php';
require_once __DIR__ . '/backend/layout.php';
require_role('owner');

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

$kode_barang  = $barang['kode_barang'] ?: $barang['kode'];
$barcode      = (string)($barang['barcode'] ?? '');
$nama_barang  = $barang['nama_barang'] ?: $barang['nama'];
$kategori_id  = (string)$barang['kategori_id'];
$merek        = (string)($barang['merek'] ?? '');
$satuan       = $barang['satuan'] ?: 'pcs';
$harga_beli   = $barang['harga_beli'];
$harga_jual   = $barang['harga_jual'];
$stok         = $barang['stok'];
$stok_minimum = $barang['stok_minimum'] ?? '0';
$rak          = (string)($barang['rak'] ?? '');
$foto_lama    = (string)($barang['foto'] ?? '');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $kode_barang  = trim($_POST['kode_barang'] ?? '');
    $barcode      = trim($_POST['barcode'] ?? '');
    $nama_barang  = trim($_POST['nama_barang'] ?? '');
    $kategori_id  = (int)($_POST['kategori_id'] ?? 0);
    $merek        = trim($_POST['merek'] ?? '');
    $satuan       = trim($_POST['satuan'] ?? 'pcs');
    if ($satuan === '') $satuan = 'pcs';
    $harga_beli   = trim($_POST['harga_beli'] ?? '0');
    $harga_jual   = trim($_POST['harga_jual'] ?? '0');
    $stok         = trim($_POST['stok'] ?? '0');
    $stok_minimum = trim($_POST['stok_minimum'] ?? '0');
    $rak          = trim($_POST['rak'] ?? '');

    $harga_beli_clean = parse_money($harga_beli);
    $harga_jual_clean = parse_money($harga_jual);
    $stok_clean       = (int)$stok;
    $stok_min_clean   = max(0, (int)$stok_minimum);

    $uploadErr = null;
    $fotoBaru = upload_gambar_aman('foto', 'barang', $uploadErr);
    $fotoFinal = $fotoBaru !== null ? $fotoBaru : ($foto_lama !== '' ? $foto_lama : null);

    if (!csrf_check()) {
        $error = 'Sesi tidak valid, silakan muat ulang halaman.';
    } elseif ($uploadErr !== null) {
        $error = $uploadErr;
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
            $cekKode = db()->prepare('SELECT id FROM barang WHERE (kode_barang = ? OR kode = ?) AND id != ? LIMIT 1');
            $cekKode->execute([$kode_barang, $kode_barang, $id]);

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
                     SET kategori_id = ?, kode = ?, kode_barang = ?, barcode = ?,
                         nama = ?, nama_barang = ?, merek = ?, kategori = ?, foto = ?,
                         harga_beli = ?, harga_jual = ?, stok = ?, stok_minimum = ?, rak = ?, satuan = ?
                     WHERE id = ?'
                );
                $upStmt->execute([
                    $kategori_id,
                    $kode_barang,
                    $kode_barang,
                    $barcode !== '' ? $barcode : null,
                    $nama_barang,
                    $nama_barang,
                    $merek !== '' ? $merek : null,
                    $kategoriRow['nama'],
                    $fotoFinal,
                    $harga_beli_clean,
                    $harga_jual_clean,
                    $stok_clean,
                    $stok_min_clean,
                    $rak !== '' ? $rak : null,
                    $satuan,
                    $id,
                ]);

                if ((float)$barang['stok'] !== (float)$stok_clean) {
                    log_riwayat_stok(
                        $id,
                        (int)current_user()['id'],
                        'penyesuaian',
                        $stok_clean - (float)$barang['stok'],
                        (float)$barang['stok'],
                        (float)$stok_clean,
                        'Edit data barang'
                    );
                }

                header('Location: barang.php?pesan=berhasil_ubah');
                exit;
            }
        } catch (PDOException $ex) {
            $sqlState = (string)$ex->getCode();
            if ($sqlState === '23505' || $sqlState === '23000') {
                $error = 'Kode barang atau barcode sudah digunakan oleh barang lain.';
            } elseif ($sqlState === '23503') {
                $error = 'Referensi kategori tidak valid.';
            } elseif ($sqlState === '23502') {
                $error = 'Terdapat kolom wajib yang masih kosong.';
            } elseif ($sqlState === '22P02') {
                $error = 'Format satuan atau angka tidak sesuai dengan aturan database.';
            } else {
                $error = 'Terjadi kesalahan saat menyimpan data barang.';
            }
        }
    }
}

$semuaKategori = [];
try {
    $semuaKategori = db()->query('SELECT id, nama FROM kategori ORDER BY nama ASC')->fetchAll();
} catch (Throwable $e) {
    $semuaKategori = [];
}
$satuanOptions = defined('SATUAN_OPTIONS') ? SATUAN_OPTIONS : [];
$satuanLabels = defined('SATUAN_LABELS') ? SATUAN_LABELS : [];
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Edit Barang - Amanah Store</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="css/global.css">
  <link rel="stylesheet" href="css/pos-ui.css">
  <link rel="stylesheet" href="css/responsive.css">
</head>
<body class="page-form">
<div class="app-shell">
  <header class="top-bar">
    <div class="top-bar-left">
      <a href="barang.php" class="icon-btn" aria-label="Kembali">&larr;</a>
      <div>
        <div class="top-bar-title">Edit Barang</div>
        <div class="top-bar-sub"><?= e($kode_barang) ?></div>
      </div>
    </div>
    <button type="submit" form="formEditBarang" class="pill pill-open" style="border:0;cursor:pointer;padding:8px 14px;background:var(--primary);color:#fff;">Simpan</button>
  </header>

  <main class="page-body">
    <?php if ($error !== ''): ?>
      <div class="alert-box alert-err"><?= e($error) ?></div>
    <?php endif; ?>

    <form id="formEditBarang" method="post" action="?id=<?= $id ?>" enctype="multipart/form-data">
      <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">

      <section class="ui-card" style="margin-bottom:14px;">
        <div class="ui-card-head"><h2 class="ui-card-title">Informasi Dasar Produk</h2></div>

        <div class="f-group">
          <label class="f-label" for="foto"><span>Foto Produk (Opsional)</span><span>Maks 2MB</span></label>
          <?php if ($foto_lama !== '' && file_exists(__DIR__ . '/' . $foto_lama)): ?>
            <img src="<?= e($foto_lama) ?>" alt="Foto saat ini" style="width:72px;height:72px;object-fit:cover;border-radius:12px;margin-bottom:8px;display:block;">
          <?php endif; ?>
          <input type="file" id="foto" name="foto" accept="image/png,image/jpeg,image/webp" class="f-input" style="padding:8px;">
        </div>

        <div style="display:grid;grid-template-columns:1fr 1fr;gap:10px;">
          <div class="f-group">
            <label class="f-label" for="kode_barang">Kode Barang *</label>
            <input class="f-input" id="kode_barang" name="kode_barang" value="<?= e($kode_barang) ?>" required>
          </div>
          <div class="f-group">
            <label class="f-label" for="barcode">Barcode</label>
            <input class="f-input" id="barcode" name="barcode" value="<?= e($barcode) ?>" placeholder="Opsional">
          </div>
        </div>

        <div class="f-group">
          <label class="f-label" for="nama_barang">Nama Barang *</label>
          <input class="f-input" id="nama_barang" name="nama_barang" value="<?= e($nama_barang) ?>" required>
        </div>

        <div class="f-group">
          <label class="f-label" for="kategori_id">Kategori Barang *</label>
          <select class="f-select" id="kategori_id" name="kategori_id" required>
            <option value="">-- Pilih Kategori --</option>
            <?php foreach ($semuaKategori as $kat): ?>
              <option value="<?= (int)$kat['id'] ?>" <?= (int)$kategori_id === (int)$kat['id'] ? 'selected' : '' ?>>
                <?= e($kat['nama']) ?>
              </option>
            <?php endforeach; ?>
          </select>
        </div>

        <div class="f-group">
          <label class="f-label" for="merek">Merek / Brand</label>
          <input class="f-input" id="merek" name="merek" value="<?= e($merek) ?>">
        </div>

        <div class="f-group" style="margin-bottom:0;">
          <label class="f-label">Satuan Barang</label>
          <input type="hidden" name="satuan" id="satuanInput" value="<?= e($satuan) ?>">
          <div class="unit-grid" id="unitGrid">
            <?php foreach ($satuanOptions as $opt): ?>
              <button type="button" class="unit-btn <?= $satuan === $opt ? 'active' : '' ?>" data-unit="<?= e($opt) ?>">
                <?= e($satuanLabels[$opt] ?? strtoupper($opt)) ?>
              </button>
            <?php endforeach; ?>
          </div>
        </div>
      </section>

      <section class="ui-card" style="margin-bottom:14px;">
        <div class="ui-card-head"><h2 class="ui-card-title">Harga &amp; Perhitungan Margin</h2></div>
        <div class="f-group">
          <label class="f-label" for="harga_beli">Harga Modal / Beli (Rp)</label>
          <input class="f-input" id="harga_beli" name="harga_beli" type="number" min="0" step="any" value="<?= e((string)$harga_beli) ?>" required>
        </div>
        <div class="f-group">
          <label class="f-label" for="harga_jual">Harga Jual Kasir (Rp)</label>
          <input class="f-input" id="harga_jual" name="harga_jual" type="number" min="0" step="any" value="<?= e((string)$harga_jual) ?>" required>
        </div>
        <div class="margin-banner" id="marginPreview">
          <div>
            <div style="font-weight:700;color:var(--primary-dark);">Estimasi Keuntungan</div>
            <div style="font-size:11px;color:var(--text-body);" id="marginPctText">0% Margin</div>
          </div>
          <strong style="font-size:15px;color:var(--primary-dark);" id="marginRpText">+Rp 0</strong>
        </div>
      </section>

      <section class="ui-card" style="margin-bottom:14px;">
        <div class="ui-card-head"><h2 class="ui-card-title">Pengaturan Stok &amp; Notifikasi</h2></div>
        <div style="display:grid;grid-template-columns:1fr 1fr;gap:10px;">
          <div class="f-group">
            <label class="f-label" for="stok">Stok Saat Ini</label>
            <input class="f-input" id="stok" name="stok" type="number" min="0" value="<?= e((string)(int)$stok) ?>" required>
          </div>
          <div class="f-group">
            <label class="f-label" for="stok_minimum">Stok Minimum</label>
            <input class="f-input" id="stok_minimum" name="stok_minimum" type="number" min="0" value="<?= e((string)(int)$stok_minimum) ?>" required>
          </div>
        </div>
        <div class="f-group" style="margin-bottom:0;">
          <label class="f-label" for="rak">Rak / Lokasi Penyimpanan</label>
          <input class="f-input" id="rak" name="rak" value="<?= e($rak) ?>">
        </div>
      </section>

      <div style="display:grid;grid-template-columns:1fr 2fr;gap:10px;">
        <a href="barang.php" class="btn-secondary">Batal</a>
        <button type="submit" class="btn-primary">Simpan Perubahan</button>
      </div>
    </form>
  </main>

  <?php render_bottom_nav('stok', true); ?>
</div>

<script>
(function(){
  var unitInput = document.getElementById('satuanInput');
  document.querySelectorAll('#unitGrid .unit-btn').forEach(function(btn){
    btn.addEventListener('click', function(){
      document.querySelectorAll('#unitGrid .unit-btn').forEach(function(b){ b.classList.remove('active'); });
      btn.classList.add('active');
      unitInput.value = btn.getAttribute('data-unit');
    });
  });

  var beli = document.getElementById('harga_beli');
  var jual = document.getElementById('harga_jual');
  var rpEl = document.getElementById('marginRpText');
  var pctEl = document.getElementById('marginPctText');
  function updateMargin(){
    var b = parseFloat(beli.value) || 0;
    var j = parseFloat(jual.value) || 0;
    var diff = j - b;
    var pct = j > 0 ? (diff / j) * 100 : 0;
    rpEl.textContent = (diff >= 0 ? '+Rp ' : '-Rp ') + Math.abs(Math.round(diff)).toLocaleString('id-ID');
    pctEl.textContent = pct.toFixed(1) + '% Margin' + (pct >= 15 ? ' \u2022 Sehat untuk kelontong' : '');
  }
  beli.addEventListener('input', updateMargin);
  jual.addEventListener('input', updateMargin);
  updateMargin();
})();
</script>
</body>
</html>