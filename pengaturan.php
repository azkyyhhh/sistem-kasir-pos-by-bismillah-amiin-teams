<?php
require_once __DIR__ . '/backend/auth.php';
require_once __DIR__ . '/backend/helpers.php';
require_once __DIR__ . '/backend/layout.php';
require_login();

$u = current_user();
$isOwner = ($u['role'] ?? '') === 'owner';
$pdo = db();
$toko = get_pengaturan_toko();
$sedangBuka = toko_sedang_buka($toko);

$pesan = '';
$error = '';

// Backup JSON lokal (tanpa password_hash / kredensial)
if (isset($_GET['backup']) && $_GET['backup'] === 'json' && $isOwner) {
    $dump = [
        'exported_at' => date('c'),
        'pengaturan_toko' => $toko,
        'kategori' => $pdo->query('SELECT * FROM kategori ORDER BY id')->fetchAll(),
        'barang' => $pdo->query('SELECT * FROM barang ORDER BY id')->fetchAll(),
        'pelanggan' => $pdo->query('SELECT * FROM pelanggan ORDER BY id')->fetchAll(),
        'penjualan' => $pdo->query('SELECT * FROM penjualan ORDER BY id')->fetchAll(),
        'detail_penjualan' => $pdo->query('SELECT * FROM detail_penjualan ORDER BY id')->fetchAll(),
        'kasbon' => $pdo->query('SELECT * FROM kasbon ORDER BY id')->fetchAll(),
        'pembayaran_kasbon' => $pdo->query('SELECT * FROM pembayaran_kasbon ORDER BY id')->fetchAll(),
    ];
    header('Content-Type: application/json; charset=utf-8');
    header('Content-Disposition: attachment; filename="backup_amanah_store_' . date('Ymd_His') . '.json"');
    echo json_encode($dump, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $isOwner) {
    if (!csrf_check()) {
        $error = 'Sesi tidak valid, silakan muat ulang halaman.';
    } else {
        $namaToko = trim($_POST['nama_toko'] ?? '');
        $slogan   = trim($_POST['slogan'] ?? '');
        $noWa     = trim($_POST['no_wa'] ?? '');
        $jamBuka  = trim($_POST['jam_buka'] ?? '06:00');
        $jamTutup = trim($_POST['jam_tutup'] ?? '22:00');
        $alamat   = trim($_POST['alamat'] ?? '');

        $uploadErr = null;
        $logoBaru = upload_gambar_aman('logo', 'logo', $uploadErr);
        $logoFinal = $logoBaru !== null ? $logoBaru : ($toko['logo'] ?: null);

        if ($uploadErr !== null) {
            $error = $uploadErr;
        } elseif ($namaToko === '') {
            $error = 'Nama toko resmi wajib diisi.';
        } else {
            try {
                $up = $pdo->prepare(
                    'UPDATE pengaturan_toko
                     SET nama_toko = ?, slogan = ?, no_wa = ?, jam_buka = ?, jam_tutup = ?, alamat = ?, logo = ?
                     WHERE id = ?'
                );
                $up->execute([
                    $namaToko,
                    $slogan !== '' ? $slogan : null,
                    $noWa !== '' ? $noWa : null,
                    $jamBuka !== '' ? $jamBuka : null,
                    $jamTutup !== '' ? $jamTutup : null,
                    $alamat !== '' ? $alamat : null,
                    $logoFinal,
                    (int)$toko['id'],
                ]);
                $toko = get_pengaturan_toko();
                $sedangBuka = toko_sedang_buka($toko);
                $pesan = 'Pengaturan toko berhasil disimpan.';
            } catch (Throwable $e) {
                $error = 'Gagal menyimpan pengaturan toko.';
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Pengaturan Toko - <?= e($toko['nama_toko']) ?></title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="css/global.css">
  <link rel="stylesheet" href="css/pos-ui.css">
  <link rel="stylesheet" href="css/responsive.css">
</head>
<body class="page-pengaturan">
<div class="app-shell">
  <header class="top-bar">
    <div class="top-bar-left">
      <a href="dashboard.php" class="icon-btn" aria-label="Kembali">&larr;</a>
      <div>
        <div class="top-bar-title">Pengaturan Toko</div>
        <div class="top-bar-sub">Amanah POS &bull; Profil &amp; Cadangan</div>
      </div>
    </div>
    <?php if ($isOwner): ?>
      <button type="submit" form="formPengaturan" class="icon-btn primary" title="Simpan" aria-label="Simpan">&#128190;</button>
    <?php endif; ?>
  </header>

  <main class="page-body">
    <?php if ($pesan !== ''): ?><div class="alert-box alert-ok"><?= e($pesan) ?></div><?php endif; ?>
    <?php if ($error !== ''): ?><div class="alert-box alert-err"><?= e($error) ?></div><?php endif; ?>

    <!-- Profile Banner -->
    <section class="ui-card settings-banner" style="display:flex;justify-content:space-between;align-items:center;gap:10px;background:var(--bg-card-yellow);">
      <div style="display:flex;align-items:center;gap:10px;">
        <div class="avatar-sq" style="border-radius:50%;"><?= e(inisial_barang($u['nama'] ?? 'US')) ?></div>
        <div>
          <div style="font-size:14px;font-weight:800;"><?= e($u['nama']) ?></div>
          <div class="ui-card-sub"><?= $isOwner ? 'Owner / Pemilik Toko' : 'Kasir Operasional' ?></div>
        </div>
      </div>
      <span class="pill <?= $sedangBuka ? 'pill-open' : 'pill-closed' ?>">
        <span class="dot"></span> <?= $sedangBuka ? 'Toko Buka' : 'Toko Tutup' ?>
      </span>
    </section>

    <div class="chip-row settings-tabs">
      <a href="pengaturan.php" class="chip active">Profil Toko</a>
      <a href="kasir.php" class="chip">Struk &amp; Kasir</a>
      <a href="kasbon.php" class="chip">Aturan Kasbon</a>
    </div>

    <!-- Profil Toko -->
    <form id="formPengaturan" method="post" action="" enctype="multipart/form-data" class="ui-card settings-form">
      <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
      <div class="ui-card-head">
        <div>
          <h2 class="ui-card-title">Profil Toko</h2>
          <div class="ui-card-sub">Identitas utama pada struk belanjaan &amp; nota</div>
        </div>
      </div>

      <div class="f-group" style="display:flex;align-items:center;gap:12px;background:var(--bg-card-subtle);padding:10px;border-radius:14px;border:1px solid var(--border-light);">
        <div class="avatar-sq" style="width:52px;height:52px;overflow:hidden;">
          <?php if (!empty($toko['logo']) && file_exists(__DIR__ . '/' . $toko['logo'])): ?>
            <img src="<?= e($toko['logo']) ?>" alt="Logo Toko" style="width:100%;height:100%;object-fit:cover;">
          <?php else: ?>
            AS
          <?php endif; ?>
        </div>
        <div style="flex:1;min-width:0;">
          <div style="font-size:13px;font-weight:800;">Logo <?= e($toko['nama_toko']) ?></div>
          <div class="ui-card-sub">Format PNG/JPG/WEBP maks. 2MB</div>
          <?php if ($isOwner): ?>
            <input type="file" name="logo" accept="image/png,image/jpeg,image/webp" style="font-size:11px;margin-top:4px;max-width:100%;">
          <?php endif; ?>
        </div>
      </div>

      <div class="f-group">
        <label class="f-label" for="nama_toko">Nama Toko Resmi</label>
        <input class="f-input" id="nama_toko" name="nama_toko" value="<?= e($toko['nama_toko']) ?>" <?= $isOwner ? 'required' : 'readonly' ?>>
      </div>

      <div class="f-group">
        <label class="f-label" for="slogan">Slogan Struk</label>
        <input class="f-input" id="slogan" name="slogan" value="<?= e((string)$toko['slogan']) ?>" <?= $isOwner ? '' : 'readonly' ?>>
      </div>

      <div style="display:grid;grid-template-columns:1fr 1fr;gap:10px;">
        <div class="f-group">
          <label class="f-label" for="no_wa">No. WhatsApp Toko</label>
          <input class="f-input" id="no_wa" name="no_wa" value="<?= e((string)$toko['no_wa']) ?>" placeholder="0812-xxxx-xxxx" <?= $isOwner ? '' : 'readonly' ?>>
        </div>
        <div class="f-group">
          <label class="f-label">Jam Operasional</label>
          <div style="display:flex;gap:4px;align-items:center;">
            <input class="f-input" type="time" name="jam_buka" value="<?= e(substr((string)$toko['jam_buka'], 0, 5)) ?>" style="padding:9px 6px;" <?= $isOwner ? '' : 'readonly' ?>>
            <span>-</span>
            <input class="f-input" type="time" name="jam_tutup" value="<?= e(substr((string)$toko['jam_tutup'], 0, 5)) ?>" style="padding:9px 6px;" <?= $isOwner ? '' : 'readonly' ?>>
          </div>
        </div>
      </div>

      <div class="f-group" style="margin-bottom:0;">
        <label class="f-label" for="alamat">Alamat Lengkap Toko</label>
        <textarea class="f-textarea" id="alamat" name="alamat" rows="2" placeholder="Masukkan alamat lengkap toko..." <?= $isOwner ? '' : 'readonly' ?>><?= e((string)$toko['alamat']) ?></textarea>
      </div>
    </form>

    <div class="settings-side">
    <!-- Cadangan Data & Kelola Kasir -->
    <section class="ui-card settings-backup">
      <div class="ui-card-head">
        <div>
          <h2 class="ui-card-title">Cadangan Data</h2>
          <div class="ui-card-sub">Ekspor lokal (JSON)</div>
        </div>
        <?php if ($isOwner): ?>
          <a href="backend/tambah_kasir.php" style="font-size:12px;font-weight:800;color:var(--primary);text-decoration:none;">+ Tambah Kasir</a>
        <?php endif; ?>
      </div>
      <div class="list-row" style="flex-direction:column;align-items:stretch;gap:8px;">
        <div style="font-size:13px;font-weight:700;">Unduh Cadangan Data Toko (JSON)</div>
        <div class="ui-card-sub">Mencakup data barang, kategori, pelanggan, penjualan, dan kasbon tanpa kata sandi akun. Sinkronisasi Google Drive otomatis belum aktif (memerlukan integrasi provider eksternal).</div>
        <?php if ($isOwner): ?>
          <a href="?backup=json" class="btn-secondary" style="text-align:center;">Backup Sekarang</a>
        <?php endif; ?>
      </div>
    </section>

    <form method="post" action="backend/logout.php" class="settings-logout">
      <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
      <button type="submit" class="btn-logout-sheet">Keluar dari Akun Kasir Ini</button>
    </form>

    <?php if ($isOwner): ?>
      <button type="submit" form="formPengaturan" class="btn-primary settings-save">Simpan Pengaturan</button>
    <?php endif; ?>
    </div>
  </main>

  <?php render_bottom_nav('lainnya', $isOwner); ?>
</div>
</body>
</html>