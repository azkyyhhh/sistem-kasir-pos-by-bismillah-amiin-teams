<?php
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/helpers.php';
require_login();

header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['ok' => false, 'error' => 'Metode tidak diizinkan.']);
    exit;
}

$raw = file_get_contents('php://input');
$data = json_decode($raw ?: '', true);
if (!is_array($data)) {
    http_response_code(400);
    echo json_encode(['ok' => false, 'error' => 'Payload JSON tidak valid.']);
    exit;
}

$csrf = (string)($data['csrf'] ?? '');
if (!hash_equals($_SESSION['csrf'] ?? '', $csrf)) {
    http_response_code(403);
    echo json_encode(['ok' => false, 'error' => 'Sesi tidak valid, silakan muat ulang halaman.']);
    exit;
}

$items = $data['items'] ?? [];
$metode = strtolower(trim((string)($data['metode_bayar'] ?? 'tunai')));
$uangDiterima = (float)($data['uang_diterima'] ?? 0);
$pelangganId = (int)($data['pelanggan_id'] ?? 0);
$pelangganBaru = trim((string)($data['pelanggan_baru'] ?? ''));
$pelangganWa = trim((string)($data['pelanggan_wa'] ?? ''));
$jatuhTempo = trim((string)($data['jatuh_tempo'] ?? ''));
$catatanKasbon = trim((string)($data['catatan'] ?? ''));

if (!in_array($metode, ['tunai', 'qris', 'transfer', 'kasbon'], true)) {
    http_response_code(422);
    echo json_encode(['ok' => false, 'error' => 'Metode pembayaran tidak valid.']);
    exit;
}

if (!is_array($items) || empty($items)) {
    http_response_code(422);
    echo json_encode(['ok' => false, 'error' => 'Keranjang belanja masih kosong.']);
    exit;
}

$pdo = db();
$userId = (int)current_user()['id'];

try {
    $pdo->beginTransaction();

    $total = 0.0;
    $resolvedItems = [];

    foreach ($items as $it) {
        $bid = (int)($it['id'] ?? 0);
        $qty = (int)($it['qty'] ?? 0);
        if ($bid <= 0 || $qty <= 0) {
            throw new RuntimeException('Item atau jumlah tidak valid.');
        }

        $st = $pdo->prepare('SELECT id, COALESCE(nama_barang, nama) AS nm, harga_beli, harga_jual, stok FROM barang WHERE id = ? AND is_aktif = true FOR UPDATE');
        $st->execute([$bid]);
        $row = $st->fetch();
        if (!$row) {
            throw new RuntimeException('Barang tidak ditemukan atau tidak aktif.');
        }

        $stokSekarang = (float)$row['stok'];
        if ($stokSekarang < $qty) {
            throw new RuntimeException('Stok "' . $row['nm'] . '" tidak mencukupi (sisa ' . $stokSekarang . ').');
        }

        $hargaJual = (float)$row['harga_jual'];
        $hargaBeli = (float)$row['harga_beli'];
        $subtotal = $hargaJual * $qty;
        $total += $subtotal;

        $resolvedItems[] = [
            'id' => $bid,
            'nama' => $row['nm'],
            'qty' => $qty,
            'harga_jual' => $hargaJual,
            'harga_beli' => $hargaBeli,
            'subtotal' => $subtotal,
            'stok_sebelum' => $stokSekarang,
            'stok_sesudah' => $stokSekarang - $qty,
        ];
    }

    if ($metode === 'tunai' && $uangDiterima < $total) {
        throw new RuntimeException('Uang diterima kurang dari total tagihan.');
    }

    if ($metode === 'kasbon') {
        if ($pelangganId <= 0 && $pelangganBaru === '') {
            throw new RuntimeException('Pilih atau masukkan nama pelanggan untuk transaksi kasbon.');
        }
        if ($pelangganId <= 0 && $pelangganBaru !== '') {
            $insPl = $pdo->prepare('INSERT INTO pelanggan (nama, no_wa) VALUES (?, ?) RETURNING id');
            $insPl->execute([$pelangganBaru, $pelangganWa !== '' ? $pelangganWa : null]);
            $pelangganId = (int)$insPl->fetchColumn();
        }
    }

    $kembalian = $metode === 'tunai' ? max(0.0, $uangDiterima - $total) : 0.0;
    $uangBayar = $metode === 'tunai' ? $uangDiterima : ($metode === 'kasbon' ? 0.0 : $total);
    $kodeTrx = 'TRX-' . date('ymdHis') . '-' . strtoupper(substr(bin2hex(random_bytes(2)), 0, 3));

    $insPenj = $pdo->prepare(
        'INSERT INTO penjualan (kode_transaksi, user_id, pelanggan_id, total, metode_bayar, uang_diterima, kembalian)
         VALUES (?, ?, ?, ?, ?, ?, ?) RETURNING id'
    );
    $insPenj->execute([
        $kodeTrx,
        $userId,
        $pelangganId > 0 ? $pelangganId : null,
        $total,
        $metode,
        $uangBayar,
        $kembalian,
    ]);
    $penjualanId = (int)$insPenj->fetchColumn();

    $insDet = $pdo->prepare(
        'INSERT INTO detail_penjualan (penjualan_id, barang_id, jumlah, harga_jual, harga_beli, subtotal)
         VALUES (?, ?, ?, ?, ?, ?)'
    );
    $updStok = $pdo->prepare('UPDATE barang SET stok = ? WHERE id = ?');

    foreach ($resolvedItems as $ri) {
        $insDet->execute([$penjualanId, $ri['id'], $ri['qty'], $ri['harga_jual'], $ri['harga_beli'], $ri['subtotal']]);
        $updStok->execute([$ri['stok_sesudah'], $ri['id']]);
        log_riwayat_stok($ri['id'], $userId, 'keluar', -$ri['qty'], $ri['stok_sebelum'], $ri['stok_sesudah'], 'Penjualan #' . $kodeTrx);
    }

    if ($metode === 'kasbon') {
        $insKasbon = $pdo->prepare(
            "INSERT INTO kasbon (penjualan_id, pelanggan_id, jatuh_tempo, catatan, total_utang, sisa_utang, status)
             VALUES (?, ?, ?, ?, ?, ?, 'belum_lunas')"
        );
        $insKasbon->execute([
            $penjualanId,
            $pelangganId,
            $jatuhTempo !== '' ? $jatuhTempo : null,
            $catatanKasbon !== '' ? $catatanKasbon : ('Kasbon transaksi #' . $kodeTrx),
            $total,
            $total,
        ]);
    }

    $pdo->commit();
    echo json_encode([
        'ok' => true,
        'penjualan_id' => $penjualanId,
        'kode_transaksi' => $kodeTrx,
        'total' => $total,
        'kembalian' => $kembalian,
        'metode_bayar' => $metode,
    ]);
} catch (Throwable $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    http_response_code(422);
    echo json_encode(['ok' => false, 'error' => $e->getMessage()]);
}