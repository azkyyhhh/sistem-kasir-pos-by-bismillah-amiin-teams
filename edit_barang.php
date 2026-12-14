<?php
require_once __DIR__ . '/backend/auth.php';
require_once __DIR__ . '/backend/helpers.php';
require_once __DIR__ . '/backend/layout.php';
require_once __DIR__ . '/backend/barang_form.php';
require_once __DIR__ . '/backend/barang_repository.php';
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
    $input = barang_form_input($_POST);
    $nilai = barang_form_nilai($input);

    $kode_barang  = $input['kode_barang'];
    $barcode      = $input['barcode'];
    $nama_barang  = $input['nama_barang'];
    $kategori_id  = $input['kategori_id'];
    $merek        = $input['merek'];
    $satuan       = $input['satuan'];
    $harga_beli   = $input['harga_beli'];
    $harga_jual   = $input['harga_jual'];
    $stok         = $input['stok'];
    $stok_minimum = $input['stok_minimum'];
    $rak          = $input['rak'];

    $uploadError = null;
    $fotoBaru = upload_gambar_aman('foto', 'barang', $uploadError);
    $fotoFinal = $fotoBaru !== null ? $fotoBaru : ($foto_lama !== '' ? $foto_lama : null);

    $error = barang_form_validasi($input, $nilai, csrf_check(), $uploadError) ?? '';

    if ($error === '') {
        $hasil = barang_perbarui($id, $input, $nilai, $fotoFinal);

        if ($hasil['error'] !== null) {
            $error = $hasil['error'];
        } else {
            if ((float)$barang['stok'] !== (float)$nilai['stok']) {
                log_riwayat_stok(
                    $id,
                    (int)current_user()['id'],
                    'penyesuaian',
                    $nilai['stok'] - (float)$barang['stok'],
                    (float)$barang['stok'],
                    (float)$nilai['stok'],
                    'Edit data barang'
                );
            }

            header('Location: barang.php?pesan=berhasil_ubah');
            exit;
        }
    }
}

$semuaKategori = barang_form_kategori_options();
$satuanOptions = SATUAN_OPTIONS;
$satuanLabels = SATUAN_LABELS;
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
    <?php if ($error !== '') : ?>
      <div class="alert-box alert-err"><?= e($error) ?></div>
    <?php endif; ?>

    <form id="formEditBarang" method="post" action="?id=<?= $id ?>" enctype="multipart/form-data">
      <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">

      <section class="ui-card" style="margin-bottom:14px;">
        <div class="ui-card-head"><h2 class="ui-card-title">Informasi Dasar Produk</h2></div>

        <div class="f-group">
          <label class="f-label" for="foto"><span>Foto Produk (Opsional)</span><span>Maks 2MB</span></label>
          <?php if ($foto_lama !== '' && file_exists(__DIR__ . '/' . $foto_lama)) : ?>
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
            <?php foreach ($semuaKategori as $kat) : ?>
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
            <?php foreach ($satuanOptions as $opt) : ?>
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