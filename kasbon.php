<?php
require_once __DIR__ . '/backend/auth.php';
require_once __DIR__ . '/backend/helpers.php';
require_once __DIR__ . '/backend/layout.php';
require_login();

$u = current_user();
$isOwner = ($u['role'] ?? '') === 'owner';
$pdo = db();

$error = '';
$pesan = '';
if (isset($_GET['pesan'])) {
    if ($_GET['pesan'] === 'berhasil_bayar') $pesan = 'Pembayaran cicilan/pelunasan kasbon berhasil dicatat.';
    elseif ($_GET['pesan'] === 'berhasil_tambah') $pesan = 'Catatan kasbon baru berhasil disimpan.';
}
if (isset($_GET['error'])) {
    $error = 'Gagal memproses data kasbon. Pastikan nominal dan data pelanggan valid.';
}

// Catat kasbon manual (tanpa POS) jika dikirim
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['aksi'] ?? '') === 'tambah_kasbon') {
    $pelangganId = (int)($_POST['pelanggan_id'] ?? 0);
    $pelangganBaru = trim($_POST['pelanggan_baru'] ?? '');
    $pelangganWa = trim($_POST['pelanggan_wa'] ?? '');
    $totalUtang = parse_money((string)($_POST['total_utang'] ?? '0'));
    $jatuhTempo = trim($_POST['jatuh_tempo'] ?? '');
    $catatan = trim($_POST['catatan'] ?? '');

    if (!csrf_check()) {
        $error = 'Sesi tidak valid, silakan muat ulang halaman.';
    } elseif ($totalUtang <= 0) {
        $error = 'Nominal utang harus lebih dari 0.';
    } elseif ($pelangganId <= 0 && $pelangganBaru === '') {
        $error = 'Pilih pelanggan atau isi nama pelanggan baru.';
    } else {
        try {
            $pdo->beginTransaction();
            if ($pelangganId <= 0) {
                $insPl = $pdo->prepare('INSERT INTO pelanggan (nama, no_wa) VALUES (?, ?) RETURNING id');
                $insPl->execute([$pelangganBaru, $pelangganWa !== '' ? $pelangganWa : null]);
                $pelangganId = (int)$insPl->fetchColumn();
            }
            $insK = $pdo->prepare(
                "INSERT INTO kasbon (pelanggan_id, jatuh_tempo, catatan, total_utang, sisa_utang, status)
                 VALUES (?, ?, ?, ?, ?, 'belum_lunas')"
            );
            $insK->execute([$pelangganId, $jatuhTempo !== '' ? $jatuhTempo : null, $catatan !== '' ? $catatan : null, $totalUtang, $totalUtang]);
            $pdo->commit();
            header('Location: kasbon.php?pesan=berhasil_tambah');
            exit;
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            $error = 'Gagal mencatat kasbon baru.';
        }
    }
}

$filterStatus = $_GET['status'] ?? 'aktif';
if (!in_array($filterStatus, ['aktif', 'lunas', 'semua'], true)) $filterStatus = 'aktif';

$where = '';
if ($filterStatus === 'aktif') $where = "WHERE k.status != 'lunas'";
elseif ($filterStatus === 'lunas') $where = "WHERE k.status = 'lunas'";

$kasbonList = $pdo->query(
    "SELECT k.*, p.nama AS nama_pelanggan, p.no_wa, pj.kode_transaksi
     FROM kasbon k
     JOIN pelanggan p ON p.id = k.pelanggan_id
     LEFT JOIN penjualan pj ON pj.id = k.penjualan_id
     $where
     ORDER BY (k.status = 'lunas') ASC, k.tanggal DESC, k.id DESC"
)->fetchAll();

$ringkas = $pdo->query(
    "SELECT COALESCE(SUM(sisa_utang) FILTER (WHERE status != 'lunas'), 0) AS total_piutang,
            COUNT(*) FILTER (WHERE status != 'lunas') AS jml_aktif,
            COUNT(*) FILTER (WHERE status = 'lunas') AS jml_lunas
     FROM kasbon"
)->fetch();

$pelangganList = $pdo->query('SELECT id, nama, no_wa FROM pelanggan ORDER BY nama ASC')->fetchAll();
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Pengelolaan Kasbon - Amanah Store</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="css/global.css">
  <link rel="stylesheet" href="css/pos-ui.css">
  <link rel="stylesheet" href="css/responsive.css">
</head>
<body class="page-kasbon">
<div class="app-shell">
  <header class="top-bar">
    <div class="top-bar-left">
      <a href="dashboard.php" class="icon-btn" aria-label="Kembali">&larr;</a>
      <div>
        <div class="top-bar-title">Catatan Kasbon</div>
        <div class="top-bar-sub">Piutang pelanggan &amp; pembayaran cicilan</div>
      </div>
    </div>
    <a href="laporan.php" class="pill pill-olive" style="text-decoration:none;">Laporan</a>
  </header>

  <main class="page-body">
    <?php if ($pesan !== ''): ?><div class="alert-box alert-ok"><?= e($pesan) ?></div><?php endif; ?>
    <?php if ($error !== ''): ?><div class="alert-box alert-err"><?= e($error) ?></div><?php endif; ?>

    <section class="stats-2x2">
      <div class="stat-box">
        <div class="stat-label">Total Piutang Aktif</div>
        <div class="stat-val" style="color:var(--accent-red);"><?= e(rupiah($ringkas['total_piutang'] ?? 0)) ?></div>
        <div class="stat-sub"><?= (int)($ringkas['jml_aktif'] ?? 0) ?> catatan belum lunas</div>
      </div>
      <div class="stat-box">
        <div class="stat-label">Sudah Lunas</div>
        <div class="stat-val" style="color:var(--primary);"><?= (int)($ringkas['jml_lunas'] ?? 0) ?></div>
        <div class="stat-sub">Catatan selesai</div>
      </div>
    </section>

    <div class="chip-row">
      <a href="?status=aktif" class="chip <?= $filterStatus === 'aktif' ? 'active' : '' ?>">Belum Lunas</a>
      <a href="?status=lunas" class="chip <?= $filterStatus === 'lunas' ? 'active' : '' ?>">Lunas</a>
      <a href="?status=semua" class="chip <?= $filterStatus === 'semua' ? 'active' : '' ?>">Semua</a>
    </div>

    <!-- Daftar Kasbon -->
    <section class="kasbon-list" style="display:flex;flex-direction:column;gap:10px;">
      <?php if (empty($kasbonList)): ?>
        <div class="ui-card"><p class="ui-card-sub">Tidak ada catatan kasbon pada filter ini.</p></div>
      <?php else: ?>
        <?php foreach ($kasbonList as $k):
          $st = $k['status'];
          $pillCls = $st === 'lunas' ? 'pill-ok' : ($st === 'dicicil' ? 'pill-info' : 'pill-warn');
        ?>
          <article class="ui-card">
            <div style="display:flex;justify-content:space-between;align-items:flex-start;gap:8px;">
              <div>
                <div style="font-size:14px;font-weight:800;"><?= e($k['nama_pelanggan']) ?></div>
                <div style="font-size:11px;color:var(--text-muted);">
                  <?= e($k['tanggal']) ?>
                  <?= !empty($k['kode_transaksi']) ? ' &bull; #' . e($k['kode_transaksi']) : '' ?>
                  <?= !empty($k['jatuh_tempo']) ? ' &bull; Tempo: ' . e($k['jatuh_tempo']) : '' ?>
                </div>
                <?php if (!empty($k['catatan'])): ?>
                  <div style="font-size:12px;color:var(--text-body);margin-top:4px;"><?= e($k['catatan']) ?></div>
                <?php endif; ?>
              </div>
              <span class="pill <?= $pillCls ?>"><?= e(str_replace('_', ' ', strtoupper($st))) ?></span>
            </div>

            <div style="display:flex;justify-content:space-between;margin-top:10px;padding-top:8px;border-top:1px dashed var(--border-light);font-size:12px;">
              <span>Total: <strong><?= e(rupiah($k['total_utang'])) ?></strong></span>
              <span>Sisa: <strong style="color:var(--accent-red);"><?= e(rupiah($k['sisa_utang'])) ?></strong></span>
            </div>

            <?php if ($st !== 'lunas'): ?>
              <form method="post" action="backend/bayar_kasbon.php" style="display:flex;gap:8px;margin-top:10px;">
                <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
                <input type="hidden" name="kasbon_id" value="<?= (int)$k['id'] ?>">
                <input type="number" name="jumlah" min="1" max="<?= (float)$k['sisa_utang'] ?>" step="any" value="<?= (float)$k['sisa_utang'] ?>" class="f-input" style="padding:8px 10px;">
                <button type="submit" class="pill pill-open" style="border:0;cursor:pointer;padding:0 14px;background:var(--primary);color:#fff;white-space:nowrap;">Bayar</button>
              </form>
            <?php endif; ?>
          </article>
        <?php endforeach; ?>
      <?php endif; ?>
    </section>

    <!-- Catat Kasbon Manual -->
    <section class="ui-card kasbon-form">
      <div class="ui-card-head"><h2 class="ui-card-title">Catat Kasbon Baru</h2></div>
      <form method="post" action="">
        <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
        <input type="hidden" name="aksi" value="tambah_kasbon">
        <div class="f-group">
          <label class="f-label" for="plId">Pelanggan</label>
          <select id="plId" name="pelanggan_id" class="f-select">
            <option value="0">-- Pelanggan Baru --</option>
            <?php foreach ($pelangganList as $pl): ?>
              <option value="<?= (int)$pl['id'] ?>"><?= e($pl['nama']) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div style="display:grid;grid-template-columns:1fr 1fr;gap:8px;" class="f-group">
          <input type="text" name="pelanggan_baru" class="f-input" placeholder="Nama pelanggan baru">
          <input type="text" name="pelanggan_wa" class="f-input" placeholder="No. WA">
        </div>
        <div style="display:grid;grid-template-columns:1fr 1fr;gap:8px;" class="f-group">
          <input type="number" name="total_utang" min="1" step="any" class="f-input" placeholder="Nominal utang (Rp)" required>
          <input type="date" name="jatuh_tempo" class="f-input">
        </div>
        <div class="f-group">
          <input type="text" name="catatan" class="f-input" placeholder="Catatan (opsional)">
        </div>
        <button type="submit" class="btn-primary">Simpan Kasbon</button>
      </form>
    </section>
  </main>

  <?php render_bottom_nav('kasbon', $isOwner); ?>
</div>
</body>
</html>