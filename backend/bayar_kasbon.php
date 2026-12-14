<?php
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/helpers.php';
require_login();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ../kasbon.php');
    exit;
}

if (!csrf_check()) {
    header('Location: ../kasbon.php?error=csrf');
    exit;
}

$kasbonId = (int)($_POST['kasbon_id'] ?? 0);
$jumlah = parse_money((string)($_POST['jumlah'] ?? '0'));
$userId = (int)current_user()['id'];

if ($kasbonId <= 0 || $jumlah <= 0) {
    header('Location: ../kasbon.php?error=input');
    exit;
}

$pdo = db();
try {
    $pdo->beginTransaction();
    $st = $pdo->prepare('SELECT id, sisa_utang, status FROM kasbon WHERE id = ? FOR UPDATE');
    $st->execute([$kasbonId]);
    $row = $st->fetch();

    if (!$row) {
        throw new RuntimeException('Data kasbon tidak ditemukan.');
    }

    $sisa = (float)$row['sisa_utang'];
    if ($sisa <= 0 || $row['status'] === 'lunas') {
        throw new RuntimeException('Kasbon sudah lunas.');
    }

    $bayar = min($jumlah, $sisa);
    $sisaBaru = max(0.0, $sisa - $bayar);
    $statusBaru = $sisaBaru <= 0 ? 'lunas' : 'dicicil';
    $tglLunas = $sisaBaru <= 0 ? date('Y-m-d') : null;

    $ins = $pdo->prepare('INSERT INTO pembayaran_kasbon (kasbon_id, user_id, jumlah) VALUES (?, ?, ?)');
    $ins->execute([$kasbonId, $userId, $bayar]);

    $upd = $pdo->prepare('UPDATE kasbon SET sisa_utang = ?, status = ?, tanggal_lunas = ? WHERE id = ?');
    $upd->execute([$sisaBaru, $statusBaru, $tglLunas, $kasbonId]);

    $pdo->commit();
    header('Location: ../kasbon.php?pesan=berhasil_bayar');
    exit;
} catch (Throwable $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    header('Location: ../kasbon.php?error=gagal');
    exit;
}