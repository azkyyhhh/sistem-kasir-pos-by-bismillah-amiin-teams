<?php
require_once __DIR__ . '/backend/auth.php';
require_once __DIR__ . '/backend/helpers.php';
require_once __DIR__ . '/backend/layout.php';
require_login();

$u = current_user();
$isOwner = ($u['role'] ?? '') === 'owner';
$pdo = db();

$periode = $_GET['periode'] ?? 'bulan';
if (!in_array($periode, ['hari', 'minggu', 'bulan', 'kustom'], true)) $periode = 'bulan';
$cari = trim($_GET['cari'] ?? '');

if ($periode === 'hari') {
    $dari = date('Y-m-d');
    $sampai = date('Y-m-d');
} elseif ($periode === 'minggu') {
    $dari = date('Y-m-d', strtotime('monday this week'));
    $sampai = date('Y-m-d');
} elseif ($periode === 'kustom') {
    $dari = preg_match('/^\d{4}-\d{2}-\d{2}$/', $_GET['dari'] ?? '') ? $_GET['dari'] : date('Y-m-01');
    $sampai = preg_match('/^\d{4}-\d{2}-\d{2}$/', $_GET['sampai'] ?? '') ? $_GET['sampai'] : date('Y-m-d');
} else {
    $dari = date('Y-m-01');
    $sampai = date('Y-m-d');
}

$startTs = $dari . ' 00:00:00';
$endTs = date('Y-m-d', strtotime($sampai . ' +1 day')) . ' 00:00:00';

// Ringkasan penjualan periode
$sumStmt = $pdo->prepare(
    "SELECT COALESCE(SUM(total), 0) AS total_omset,
            COUNT(*) AS total_nota,
            COALESCE(SUM(total) FILTER (WHERE metode_bayar = 'tunai'), 0) AS omset_tunai,
            COUNT(*) FILTER (WHERE metode_bayar = 'tunai') AS cnt_tunai,
            COALESCE(SUM(total) FILTER (WHERE metode_bayar IN ('qris', 'transfer')), 0) AS omset_nontunai,
            COUNT(*) FILTER (WHERE metode_bayar IN ('qris', 'transfer')) AS cnt_nontunai,
            COALESCE(SUM(total) FILTER (WHERE metode_bayar = 'kasbon'), 0) AS omset_kasbon,
            COUNT(*) FILTER (WHERE metode_bayar = 'kasbon') AS cnt_kasbon
     FROM penjualan
     WHERE tanggal >= ? AND tanggal < ?"
);
$sumStmt->execute([$startTs, $endTs]);
$sum = $sumStmt->fetch() ?: [];

$totalOmset = (float)($sum['total_omset'] ?? 0);
$totalNota = (int)($sum['total_nota'] ?? 0);
$rataNota = $totalNota > 0 ? ($totalOmset / $totalNota) : 0.0;

$estimasiLaba = 0.0;
if ($isOwner) {
    $labaStmt = $pdo->prepare(
        "SELECT COALESCE(SUM((dp.harga_jual - dp.harga_beli) * dp.jumlah), 0)
         FROM detail_penjualan dp
         JOIN penjualan p ON p.id = dp.penjualan_id
         WHERE p.tanggal >= ? AND p.tanggal < ?"
    );
    $labaStmt->execute([$startTs, $endTs]);
    $estimasiLaba = (float)$labaStmt->fetchColumn();
}
$marginPct = $totalOmset > 0 ? ($estimasiLaba / $totalOmset) * 100 : 0.0;

// Daftar transaksi + filter pencarian
$trxSql = "SELECT p.*, pl.nama AS nama_pelanggan,
                  (SELECT COALESCE(SUM(dp.jumlah), 0) FROM detail_penjualan dp WHERE dp.penjualan_id = p.id) AS jml_item
           FROM penjualan p
           LEFT JOIN pelanggan pl ON pl.id = p.pelanggan_id
           WHERE p.tanggal >= ? AND p.tanggal < ?";
$trxParams = [$startTs, $endTs];
if ($cari !== '') {
    $trxSql .= " AND (p.kode_transaksi ILIKE ? OR COALESCE(pl.nama, '') ILIKE ?)";
    $like = '%' . $cari . '%';
    $trxParams[] = $like;
    $trxParams[] = $like;
}
$trxSql .= " ORDER BY p.tanggal DESC, p.id DESC LIMIT 200";
$trxStmt = $pdo->prepare($trxSql);
$trxStmt->execute($trxParams);
$trxList = $trxStmt->fetchAll();

// Ekspor CSV / Excel
$export = $_GET['export'] ?? '';
if ($export === 'csv') {
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="laporan_penjualan_' . $dari . '_sd_' . $sampai . '.csv"');
    $out = fopen('php://output', 'w');
    fputcsv($out, ['Kode Transaksi', 'Tanggal', 'Pelanggan', 'Metode Bayar', 'Jumlah Item', 'Total (Rp)']);
    foreach ($trxList as $r) {
        fputcsv($out, [
            $r['kode_transaksi'],
            $r['tanggal'],
            $r['nama_pelanggan'] ?: 'Umum',
            strtoupper($r['metode_bayar']),
            (float)$r['jml_item'],
            (float)$r['total'],
        ]);
    }
    fclose($out);
    exit;
}
if ($export === 'excel') {
    header('Content-Type: application/vnd.ms-excel; charset=utf-8');
    header('Content-Disposition: attachment; filename="laporan_penjualan_' . $dari . '_sd_' . $sampai . '.xls"');
    echo "<table border='1'><tr><th>Kode Transaksi</th><th>Tanggal</th><th>Pelanggan</th><th>Metode Bayar</th><th>Jumlah Item</th><th>Total</th></tr>";
    foreach ($trxList as $r) {
        echo '<tr><td>' . e($r['kode_transaksi']) . '</td><td>' . e($r['tanggal']) . '</td><td>' . e($r['nama_pelanggan'] ?: 'Umum') . '</td><td>' . e(strtoupper($r['metode_bayar'])) . '</td><td>' . (float)$r['jml_item'] . '</td><td>' . (float)$r['total'] . '</td></tr>';
    }
    echo '</table>';
    exit;
}

// Tren harian (Sen..Min atau per hari dalam rentang)
$trendRows = $pdo->prepare(
    "SELECT to_char(tanggal::date, 'DD/MM') AS tgl, COALESCE(SUM(total), 0) AS omset
     FROM penjualan WHERE tanggal >= ? AND tanggal < ?
     GROUP BY tanggal::date ORDER BY tanggal::date ASC LIMIT 7"
);
$trendRows->execute([$startTs, $endTs]);
$bars = $trendRows->fetchAll();
$maxBar = 1.0;
foreach ($bars as $b) if ((float)$b['omset'] > $maxBar) $maxBar = (float)$b['omset'];

$pctTunai = $totalOmset > 0 ? round(((float)($sum['omset_tunai'] ?? 0) / $totalOmset) * 100) : 0;
$pctNonTunai = $totalOmset > 0 ? round(((float)($sum['omset_nontunai'] ?? 0) / $totalOmset) * 100) : 0;
$pctKasbon = $totalOmset > 0 ? max(0, 100 - $pctTunai - $pctNonTunai) : 0;

$qsBase = http_build_query(['periode' => $periode, 'dari' => $dari, 'sampai' => $sampai, 'cari' => $cari]);
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Laporan Penjualan - Amanah Store</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="css/global.css">
  <link rel="stylesheet" href="css/pos-ui.css">
  <link rel="stylesheet" href="css/responsive.css">
</head>
<body class="page-laporan">
<div class="app-shell">
  <header class="top-bar">
    <div class="top-bar-left">
      <a href="dashboard.php" class="icon-btn" aria-label="Kembali">&larr;</a>
      <div>
        <div class="top-bar-title">Laporan Penjualan</div>
        <div class="top-bar-sub">Ringkasan &amp; Analisis Transaksi Toko</div>
      </div>
    </div>
    <div class="top-bar-actions">
      <a href="?<?= e($qsBase) ?>&export=excel" class="pill pill-open" style="text-decoration:none;">Excel</a>
      <a href="?<?= e($qsBase) ?>&export=csv" class="pill pill-olive" style="text-decoration:none;">CSV</a>
    </div>
  </header>

  <main class="page-body">
    <!-- Period Tabs -->
    <div class="chip-row">
      <a href="?periode=hari" class="chip <?= $periode === 'hari' ? 'active' : '' ?>">Hari Ini</a>
      <a href="?periode=minggu" class="chip <?= $periode === 'minggu' ? 'active' : '' ?>">Minggu Ini</a>
      <a href="?periode=bulan" class="chip <?= $periode === 'bulan' ? 'active' : '' ?>">Bulan Ini</a>
      <a href="?periode=kustom&dari=<?= e($dari) ?>&sampai=<?= e($sampai) ?>" class="chip <?= $periode === 'kustom' ? 'active' : '' ?>">Kustom</a>
    </div>

    <?php if ($periode === 'kustom'): ?>
      <form method="get" action="" class="ui-card report-filter" style="display:grid;grid-template-columns:1fr 1fr auto;gap:8px;align-items:end;">
        <input type="hidden" name="periode" value="kustom">
        <div><div class="f-label">Dari</div><input type="date" name="dari" value="<?= e($dari) ?>" class="f-input" style="padding:8px;"></div>
        <div><div class="f-label">Sampai</div><input type="date" name="sampai" value="<?= e($sampai) ?>" class="f-input" style="padding:8px;"></div>
        <button type="submit" class="btn-primary" style="padding:10px 14px;width:auto;">Terapkan</button>
      </form>
    <?php else: ?>
      <div class="ui-card-sub report-period" style="font-weight:700;">Periode: <?= e($dari) ?> s/d <?= e($sampai) ?></div>
    <?php endif; ?>

    <!-- Summary Cards -->
    <section class="stats-2x2">
      <div class="stat-box">
        <div class="stat-label">Total Penjualan</div>
        <div class="stat-val"><?= e(rupiah($totalOmset)) ?></div>
        <div class="stat-sub"><?= $totalNota ?> transaksi tercatat</div>
      </div>
      <div class="stat-box">
        <div class="stat-label">Rata-rata Nota</div>
        <div class="stat-val"><?= e(rupiah($rataNota)) ?></div>
        <div class="stat-sub">Per transaksi</div>
      </div>
    </section>

    <?php if ($isOwner): ?>
    <section class="ui-card report-profit" style="background:var(--primary-tint);border-color:var(--primary-light);">
      <div class="stat-label">Estimasi Laba</div>
      <div class="stat-val" style="color:var(--primary-dark);font-size:22px;"><?= e(rupiah($estimasiLaba)) ?></div>
      <div><span class="pill pill-open">Margin <?= number_format($marginPct, 1, ',', '.') ?>%</span> <span class="ui-card-sub">Gross</span></div>
    </section>
    <?php endif; ?>

    <!-- Tren Penjualan -->
    <section class="ui-card report-chart">
      <div class="ui-card-head">
        <div>
          <h2 class="ui-card-title">Tren Penjualan</h2>
          <div class="ui-card-sub">Tunai (<?= $pctTunai ?>%) &bull; Non-Tunai (<?= $pctNonTunai ?>%)</div>
        </div>
      </div>
      <?php if (empty($bars)): ?>
        <p class="ui-card-sub">Belum ada data transaksi pada periode ini.</p>
      <?php else: ?>
        <div class="bar-chart">
          <?php foreach ($bars as $b):
            $h = $maxBar > 0 ? round(((float)$b['omset'] / $maxBar) * 100) : 0;
            $peak = (float)$b['omset'] >= $maxBar && (float)$b['omset'] > 0;
          ?>
            <div class="bar-col">
              <span class="bar-val"><?= e(rupiah_singkat($b['omset'])) ?></span>
              <div class="bar-fill <?= $peak ? 'peak' : '' ?>" style="height:<?= max(8, $h) ?>%;"></div>
              <span class="bar-lbl"><?= e($b['tgl']) ?></span>
            </div>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>
    </section>

    <!-- Metode Pembayaran -->
    <section class="ui-card report-payment">
      <div class="ui-card-head">
        <div>
          <h2 class="ui-card-title">Metode Pembayaran</h2>
          <div class="ui-card-sub">Arus kas masuk &amp; piutang pelanggan</div>
        </div>
      </div>
      <div style="height:8px;border-radius:999px;background:var(--border-light);overflow:hidden;display:flex;margin-bottom:12px;">
        <div style="width:<?= $pctTunai ?>%;background:var(--primary);"></div>
        <div style="width:<?= $pctNonTunai ?>%;background:var(--accent-blue);"></div>
        <div style="width:<?= $pctKasbon ?>%;background:var(--accent-orange);"></div>
      </div>
      <div style="display:flex;flex-direction:column;gap:8px;">
        <div class="list-row">
          <div><strong style="font-size:13px;">Uang Tunai (Cash)</strong><div class="ui-card-sub"><?= (int)($sum['cnt_tunai'] ?? 0) ?> transaksi &bull; <?= $pctTunai ?>%</div></div>
          <div style="text-align:right;"><strong><?= e(rupiah($sum['omset_tunai'] ?? 0)) ?></strong><div class="ui-card-sub" style="color:var(--primary);">Langsung Cair</div></div>
        </div>
        <div class="list-row">
          <div><strong style="font-size:13px;">QRIS &amp; Transfer Bank</strong><div class="ui-card-sub"><?= (int)($sum['cnt_nontunai'] ?? 0) ?> transaksi &bull; <?= $pctNonTunai ?>%</div></div>
          <div style="text-align:right;"><strong><?= e(rupiah($sum['omset_nontunai'] ?? 0)) ?></strong><div class="ui-card-sub" style="color:var(--accent-blue);">Masuk Rekening</div></div>
        </div>
        <div class="list-row">
          <div><strong style="font-size:13px;">Kasbon (Utang Belanja)</strong><div class="ui-card-sub"><?= (int)($sum['cnt_kasbon'] ?? 0) ?> catatan &bull; <?= $pctKasbon ?>%</div></div>
          <div style="text-align:right;"><strong><?= e(rupiah($sum['omset_kasbon'] ?? 0)) ?></strong><div class="ui-card-sub" style="color:var(--accent-orange);">Perlu Ditagih</div></div>
        </div>
      </div>
    </section>

    <!-- Riwayat Transaksi Terkini -->
    <section class="ui-card report-history">
      <div class="ui-card-head">
        <h2 class="ui-card-title">Riwayat Transaksi Terkini</h2>
        <span class="ui-card-sub"><?= count($trxList) ?> Nota</span>
      </div>
      <form method="get" action="" class="search-box" style="margin-bottom:10px;">
        <input type="hidden" name="periode" value="<?= e($periode) ?>">
        <input type="hidden" name="dari" value="<?= e($dari) ?>">
        <input type="hidden" name="sampai" value="<?= e($sampai) ?>">
        <input type="text" name="cari" value="<?= e($cari) ?>" placeholder="Cari ID nota / nama pelanggan...">
      </form>
      <?php if (empty($trxList)): ?>
        <p class="ui-card-sub">Belum ada transaksi ditemukan.</p>
      <?php else: ?>
        <div style="display:flex;flex-direction:column;gap:8px;">
          <?php foreach ($trxList as $t):
            $m = strtolower((string)$t['metode_bayar']);
            $mCls = $m === 'kasbon' ? 'pill-warn' : ($m === 'tunai' ? 'pill-open' : 'pill-info');
          ?>
            <div class="list-row">
              <div>
                <div style="display:flex;align-items:center;gap:6px;">
                  <strong style="font-size:13px;">#<?= e($t['kode_transaksi']) ?></strong>
                  <span class="pill <?= $mCls ?>"><?= e(strtoupper($m)) ?></span>
                </div>
                <div class="ui-card-sub">
                  <?= e(date('H:i', strtotime($t['tanggal']))) ?> WIB &bull; <?= (float)$t['jml_item'] ?> barang
                  <?= !empty($t['nama_pelanggan']) ? ' (' . e($t['nama_pelanggan']) . ')' : '' ?>
                </div>
              </div>
              <div style="text-align:right;">
                <strong><?= e(rupiah($t['total'])) ?></strong>
                <div class="ui-card-sub" style="color:<?= $m === 'kasbon' ? 'var(--accent-orange)' : 'var(--primary)' ?>;">
                  <?= $m === 'kasbon' ? 'Tercatat Kasbon' : 'Sukses' ?>
                </div>
              </div>
            </div>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>
    </section>

    <a href="?<?= e($qsBase) ?>&export=csv" class="btn-primary">Download Laporan Lengkap (CSV)</a>
  </main>

  <?php render_bottom_nav('lainnya', $isOwner); ?>
</div>
</body>
</html>