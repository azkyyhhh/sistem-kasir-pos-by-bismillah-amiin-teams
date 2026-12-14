<?php
require_once __DIR__ . '/backend/auth.php';
require_once __DIR__ . '/backend/helpers.php';
require_once __DIR__ . '/backend/layout.php';
require_login();

$user = current_user();
$isOwner = ($user['role'] ?? '') === 'owner';
$pdo = db();
$toko = get_pengaturan_toko();
$sedangBuka = toko_sedang_buka($toko);

$periode = $_GET['periode'] ?? 'hari';
if (!in_array($periode, ['hari', 'minggu', 'bulan'], true)) {
    $periode = 'hari';
}

// Statistik Barang & Stok Menipis
$totalBarang = 0;
$stokMenipisCount = 0;
$stokHabisCount = 0;
$daftarMenipis = [];
try {
    $totalBarang = (int)$pdo->query("SELECT COUNT(*) FROM barang WHERE is_aktif = true")->fetchColumn();
    $stokHabisCount = (int)$pdo->query("SELECT COUNT(*) FROM barang WHERE is_aktif = true AND stok <= 0")->fetchColumn();
    $stokMenipisCount = (int)$pdo->query(
        "SELECT COUNT(*) FROM barang WHERE is_aktif = true AND stok <= (CASE WHEN stok_minimum > 0 THEN stok_minimum ELSE " . STOK_MINIMUM_DEFAULT . " END)"
    )->fetchColumn();

    $daftarMenipis = $pdo->query(
        "SELECT id, nama_barang, nama, stok, stok_minimum, satuan
         FROM barang
         WHERE is_aktif = true AND stok <= (CASE WHEN stok_minimum > 0 THEN stok_minimum ELSE " . STOK_MINIMUM_DEFAULT . " END)
         ORDER BY stok ASC, id ASC
         LIMIT 3"
    )->fetchAll();
} catch (Throwable $e) {
    // fallback aman
}

// Statistik Penjualan Hari Ini vs Kemarin
$salesToday = 0.0;
$salesYesterday = 0.0;
$trxToday = 0;
$avgToday = 0.0;
$profitToday = 0.0;
$marginPct = 0.0;
$recentTrx = [];
$chartBars = [];

try {
    $rowToday = $pdo->query(
        "SELECT COALESCE(SUM(total), 0) AS omset, COUNT(*) AS jml
         FROM penjualan
         WHERE tanggal >= CURRENT_DATE AND tanggal < CURRENT_DATE + INTERVAL '1 day'"
    )->fetch();
    $salesToday = (float)($rowToday['omset'] ?? 0);
    $trxToday = (int)($rowToday['jml'] ?? 0);
    $avgToday = $trxToday > 0 ? ($salesToday / $trxToday) : 0.0;

    $salesYesterday = (float)$pdo->query(
        "SELECT COALESCE(SUM(total), 0) FROM penjualan
         WHERE tanggal >= CURRENT_DATE - INTERVAL '1 day' AND tanggal < CURRENT_DATE"
    )->fetchColumn();

    if ($isOwner) {
        $profitToday = (float)$pdo->query(
            "SELECT COALESCE(SUM((dp.harga_jual - dp.harga_beli) * dp.jumlah), 0)
             FROM detail_penjualan dp
             JOIN penjualan p ON p.id = dp.penjualan_id
             WHERE p.tanggal >= CURRENT_DATE AND p.tanggal < CURRENT_DATE + INTERVAL '1 day'"
        )->fetchColumn();
        $marginPct = $salesToday > 0 ? ($profitToday / $salesToday) * 100 : 0.0;
    }

    $recentTrx = $pdo->query(
        "SELECT p.id, p.kode_transaksi, p.tanggal, p.total, p.metode_bayar,
                pl.nama AS nama_pelanggan,
                (SELECT COALESCE(SUM(dp.jumlah), 0) FROM detail_penjualan dp WHERE dp.penjualan_id = p.id) AS total_item
         FROM penjualan p
         LEFT JOIN pelanggan pl ON pl.id = p.pelanggan_id
         ORDER BY p.tanggal DESC, p.id DESC
         LIMIT 5"
    )->fetchAll();

    if ($periode === 'hari') {
        $buckets = ['08:00' => 0.0, '10:00' => 0.0, '12:00' => 0.0, '14:00' => 0.0, '16:00' => 0.0, '18:00' => 0.0];
        $rows = $pdo->query(
            "SELECT EXTRACT(HOUR FROM tanggal)::int AS jam, COALESCE(SUM(total), 0) AS omset
             FROM penjualan
             WHERE tanggal >= CURRENT_DATE AND tanggal < CURRENT_DATE + INTERVAL '1 day'
             GROUP BY jam"
        )->fetchAll();
        foreach ($rows as $r) {
            $j = (int)$r['jam'];
            if ($j < 10) {
                $buckets['08:00'] += (float)$r['omset'];
            } elseif ($j < 12) {
                $buckets['10:00'] += (float)$r['omset'];
            } elseif ($j < 14) {
                $buckets['12:00'] += (float)$r['omset'];
            } elseif ($j < 16) {
                $buckets['14:00'] += (float)$r['omset'];
            } elseif ($j < 18) {
                $buckets['16:00'] += (float)$r['omset'];
            } else {
                $buckets['18:00'] += (float)$r['omset'];
            }
        }
        foreach ($buckets as $lbl => $val) {
            $chartBars[] = ['label' => $lbl, 'val' => $val];
        }
    } elseif ($periode === 'minggu') {
        $hariMap = [1 => 'Sen', 2 => 'Sel', 3 => 'Rab', 4 => 'Kam', 5 => 'Jum', 6 => 'Sab', 7 => 'Min'];
        $buckets = array_fill_keys(array_values($hariMap), 0.0);
        $rows = $pdo->query(
            "SELECT EXTRACT(ISODOW FROM tanggal)::int AS dow, COALESCE(SUM(total), 0) AS omset
             FROM penjualan
             WHERE tanggal >= date_trunc('week', CURRENT_DATE)
             GROUP BY dow"
        )->fetchAll();
        foreach ($rows as $r) {
            $d = (int)$r['dow'];
            if (isset($hariMap[$d])) {
                $buckets[$hariMap[$d]] = (float)$r['omset'];
            }
        }
        foreach ($buckets as $lbl => $val) {
            $chartBars[] = ['label' => $lbl, 'val' => $val];
        }
    } else {
        $rows = $pdo->query(
            "SELECT to_char(date_trunc('week', tanggal), 'DD/MM') AS mgg, COALESCE(SUM(total), 0) AS omset
             FROM penjualan
             WHERE tanggal >= date_trunc('month', CURRENT_DATE)
             GROUP BY date_trunc('week', tanggal)
             ORDER BY date_trunc('week', tanggal) ASC"
        )->fetchAll();
        foreach ($rows as $r) {
            $chartBars[] = ['label' => $r['mgg'], 'val' => (float)$r['omset']];
        }
        if (empty($chartBars)) {
            $chartBars = [['label' => 'Mgg 1', 'val' => 0], ['label' => 'Mgg 2', 'val' => 0], ['label' => 'Mgg 3', 'val' => 0], ['label' => 'Mgg 4', 'val' => 0]];
        }
    }
} catch (Throwable $e) {
    // fallback aman
}

$maxChart = 1.0;
foreach ($chartBars as $cb) {
    if ($cb['val'] > $maxChart) {
        $maxChart = $cb['val'];
    }
}
$growthPct = $salesYesterday > 0 ? (($salesToday - $salesYesterday) / $salesYesterday) * 100 : null;
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Dashboard - <?= e($toko['nama_toko']) ?></title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="css/global.css">
  <link rel="stylesheet" href="css/pos-ui.css">
  <link rel="stylesheet" href="css/responsive.css">
</head>
<body class="page-dashboard">
<div class="app-shell">
  <header class="top-bar">
    <div class="top-bar-left">
      <div class="icon-btn primary" aria-hidden="true">
        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2">
          <path d="m2 7 4.41-4.41A2 2 0 0 1 7.83 2h8.34a2 2 0 0 1 1.42.59L22 7"/>
          <path d="M4 12v8a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2v-8"/>
          <path d="M15 22v-4a2 2 0 0 1-2-2h-2a2 2 0 0 1-2 2v4"/>
        </svg>
      </div>
      <div>
        <div class="top-bar-title"><?= e($toko['nama_toko']) ?></div>
        <div class="top-bar-sub"><?= e(ucfirst($user['role'] ?? 'kasir')) ?></div>
      </div>
    </div>
    <div class="top-bar-actions">
      <a href="barang.php?status=menipis" class="icon-btn" title="Notifikasi Stok Menipis" aria-label="Notifikasi Stok Menipis">
        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
          <path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9"/>
          <path d="M13.73 21a2 2 0 0 1-3.46 0"/>
        </svg>
        <?php if ($stokMenipisCount > 0) :
            ?><span class="notif-dot"></span><?php
        endif; ?>
      </a>
    </div>
  </header>

  <main class="page-body">
    <!-- Welcome Card -->
    <section class="ui-card" style="display:flex;justify-content:space-between;align-items:center;gap:10px;">
      <div>
        <div class="ui-card-sub"><?= e(tanggal_indonesia()) ?></div>
        <h1 style="font-size:18px;font-weight:800;margin-top:3px;"><?= e(sapaan_waktu()) ?>, <?= e($user['nama']) ?>!</h1>
      </div>
      <span class="pill <?= $sedangBuka ? 'pill-open' : 'pill-closed' ?>">
        <span class="dot"></span> <?= $sedangBuka ? 'Toko Buka' : 'Toko Tutup' ?>
      </span>
    </section>

    <!-- 2x2 Stats Grid -->
    <section class="stats-2x2" aria-label="Ringkasan Hari Ini">
      <div class="stat-box">
        <div class="stat-label">Penjualan Hari Ini</div>
        <div class="stat-val"><?= e(rupiah($salesToday)) ?></div>
        <div class="stat-sub">
          <?php if ($growthPct !== null) : ?>
            <span class="pill pill-olive"><?= ($growthPct >= 0 ? '+' : '') . number_format($growthPct, 0) ?>%</span> vs kemarin
          <?php else : ?>
            Belum ada pembanding kemarin
          <?php endif; ?>
        </div>
      </div>

      <div class="stat-box">
        <div class="stat-label">Jumlah Transaksi</div>
        <div class="stat-val"><?= number_format($trxToday, 0, ',', '.') ?> Transaksi</div>
        <div class="stat-sub">Rata-rata <?= e($avgToday > 0 ? 'Rp ' . rupiah_singkat($avgToday) : 'Rp 0') ?></div>
      </div>

      <a href="barang.php" class="stat-box">
        <div class="stat-label">Total Barang</div>
        <div class="stat-val"><?= number_format($totalBarang, 0, ',', '.') ?> Produk</div>
        <div class="stat-sub" style="<?= $stokMenipisCount > 0 ? 'color:var(--accent-red);font-weight:700;' : '' ?>">
          <?= number_format($stokMenipisCount, 0, ',', '.') ?> Menipis / Habis
        </div>
      </a>

      <?php if ($isOwner) : ?>
      <div class="stat-box">
        <div class="stat-label">Estimasi Untung</div>
        <div class="stat-val" style="color:var(--primary);"><?= e(rupiah($profitToday)) ?></div>
        <div class="stat-sub">Margin ~<?= number_format($marginPct, 1, ',', '.') ?>%</div>
      </div>
      <?php else : ?>
      <a href="kasbon.php" class="stat-box">
        <div class="stat-label">Akses Kasir</div>
        <div class="stat-val" style="font-size:15px;">Siap Melayani</div>
        <div class="stat-sub">Kelola transaksi &amp; kasbon</div>
      </a>
      <?php endif; ?>
    </section>

    <!-- Aksi Cepat -->
    <section>
      <div class="ui-card-head" style="margin-bottom:8px;">
        <h2 class="ui-card-title">Aksi Cepat</h2>
        <span class="ui-card-sub">Operasional</span>
      </div>
      <div class="quick-4">
        <a href="kasir.php" class="quick-btn dark">
          <div class="quick-icon">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><rect x="2" y="4" width="20" height="16" rx="2"/><path d="M6 12h12"/></svg>
          </div>
          <span>Transaksi<br>Baru</span>
        </a>
        <?php if ($isOwner) : ?>
        <a href="tambah_barang.php" class="quick-btn">
          <div class="quick-icon">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><rect x="3" y="3" width="18" height="18" rx="2"/><path d="M12 8v8M8 12h8"/></svg>
          </div>
          <span>Tambah<br>Barang</span>
        </a>
        <a href="barang_masuk.php" class="quick-btn">
          <div class="quick-icon">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" y1="15" x2="12" y2="3"/></svg>
          </div>
          <span>Barang<br>Masuk</span>
        </a>
        <?php else : ?>
        <a href="barang.php" class="quick-btn">
          <div class="quick-icon">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M21 16V8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16z"/></svg>
          </div>
          <span>Cek<br>Stok</span>
        </a>
        <a href="laporan.php" class="quick-btn">
          <div class="quick-icon">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M3 3v18h18"/><path d="m19 9-5 5-4-4-3 3"/></svg>
          </div>
          <span>Laporan<br>Harian</span>
        </a>
        <?php endif; ?>
        <a href="kasbon.php" class="quick-btn">
          <div class="quick-icon">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M2 3h6a4 4 0 0 1 4 4v14a3 3 0 0 0-3-3H2z"/><path d="M22 3h-6a4 4 0 0 0-4 4v14a3 3 0 0 1 3-3h7z"/></svg>
          </div>
          <span>Catat<br>Kasbon</span>
        </a>
      </div>
    </section>

    <!-- Peringatan Stok Menipis -->
    <section class="ui-card">
      <div class="ui-card-head">
        <h2 class="ui-card-title">Peringatan Stok Menipis</h2>
        <span class="pill pill-warn"><?= number_format($stokMenipisCount, 0, ',', '.') ?> Item</span>
      </div>
      <?php if (empty($daftarMenipis)) : ?>
        <p class="ui-card-sub">Semua stok barang aman.</p>
      <?php else : ?>
        <div style="display:flex;flex-direction:column;gap:8px;">
          <?php foreach ($daftarMenipis as $item) :
                $nm = $item['nama_barang'] ?: $item['nama'];
                $minVal = (float)$item['stok_minimum'] > 0 ? (float)$item['stok_minimum'] : STOK_MINIMUM_DEFAULT;
                ?>
            <div class="list-row">
              <div style="display:flex;align-items:center;gap:10px;min-width:0;">
                <div class="avatar-sq"><?= e(inisial_barang($nm)) ?></div>
                <div style="min-width:0;">
                  <div style="font-size:13px;font-weight:800;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;"><?= e($nm) ?></div>
                  <div style="font-size:11px;color:var(--text-muted);">
                    Sisa <strong style="color:var(--accent-red);"><?= (float)$item['stok'] ?> <?= e($item['satuan']) ?></strong> &bull; Min <?= $minVal ?>
                  </div>
                </div>
              </div>
                <?php if ($isOwner) : ?>
                <a href="barang_masuk.php?barang_id=<?= (int)$item['id'] ?>" class="pill pill-open" style="text-decoration:none;padding:7px 12px;">Restok</a>
                <?php endif; ?>
            </div>
          <?php endforeach; ?>
        </div>
        <div style="text-align:center;margin-top:10px;">
          <a href="barang.php?status=menipis" style="font-size:12px;font-weight:700;color:var(--primary);text-decoration:none;">Lihat Semua Stok Menipis &rarr;</a>
        </div>
      <?php endif; ?>
    </section>

    <!-- Grafik Penjualan -->
    <section class="ui-card">
      <div class="ui-card-head">
        <div>
          <h2 class="ui-card-title">Grafik Penjualan</h2>
          <div class="ui-card-sub">Statistik omset toko</div>
        </div>
        <div style="display:flex;gap:4px;">
          <a href="?periode=hari" class="chip <?= $periode === 'hari' ? 'active' : '' ?>" style="padding:5px 10px;">Hari Ini</a>
          <a href="?periode=minggu" class="chip <?= $periode === 'minggu' ? 'active' : '' ?>" style="padding:5px 10px;">Minggu</a>
          <a href="?periode=bulan" class="chip <?= $periode === 'bulan' ? 'active' : '' ?>" style="padding:5px 10px;">Bulan</a>
        </div>
      </div>
      <div class="bar-chart">
        <?php foreach ($chartBars as $bar) :
            $pct = $maxChart > 0 ? round(($bar['val'] / $maxChart) * 100) : 0;
            $isPeak = $bar['val'] > 0 && $bar['val'] >= $maxChart;
            ?>
          <div class="bar-col">
            <span class="bar-val"><?= $bar['val'] > 0 ? e(rupiah_singkat($bar['val'])) : '0' ?></span>
            <div class="bar-fill <?= $isPeak ? 'peak' : '' ?>" style="height: <?= max(6, $pct) ?>%;"></div>
            <span class="bar-lbl"><?= e($bar['label']) ?></span>
          </div>
        <?php endforeach; ?>
      </div>
    </section>

    <!-- Transaksi Terakhir -->
    <section class="ui-card">
      <div class="ui-card-head">
        <h2 class="ui-card-title">Transaksi Terakhir</h2>
        <a href="laporan.php" style="font-size:12px;font-weight:700;color:var(--primary);text-decoration:none;">Semua</a>
      </div>
      <?php if (empty($recentTrx)) : ?>
        <p class="ui-card-sub">Belum ada transaksi penjualan tercatat.</p>
      <?php else : ?>
        <div style="display:flex;flex-direction:column;gap:8px;">
          <?php foreach ($recentTrx as $trx) :
                $metode = strtolower((string)$trx['metode_bayar']);
                $badgeClass = $metode === 'kasbon' ? 'pill-warn' : ($metode === 'qris' || $metode === 'transfer' ? 'pill-info' : 'pill-open');
                ?>
            <div class="list-row">
              <div>
                <div style="display:flex;align-items:center;gap:6px;">
                  <strong style="font-size:13px;">#<?= e($trx['kode_transaksi']) ?></strong>
                  <span class="pill <?= $badgeClass ?>"><?= e(strtoupper($metode)) ?></span>
                </div>
                <div style="font-size:11px;color:var(--text-muted);margin-top:2px;">
                  <?= !empty($trx['nama_pelanggan']) ? e($trx['nama_pelanggan']) . ' &bull; ' : '' ?>
                  <?= e(date('H:i', strtotime($trx['tanggal']))) ?> &bull; <?= (float)$trx['total_item'] ?> item
                </div>
              </div>
              <strong style="font-size:13px;<?= $metode === 'kasbon' ? 'color:var(--accent-red);' : '' ?>"><?= e(rupiah($trx['total'])) ?></strong>
            </div>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>
    </section>
  </main>

  <?php render_bottom_nav('dashboard', $isOwner); ?>
</div>
</body>
</html>