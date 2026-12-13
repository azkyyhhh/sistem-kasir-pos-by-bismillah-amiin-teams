<?php

// Logika pencarian, statistik, dan pesan notifikasi halaman barang.php.

/**
 * Ambil parameter filter dari query string dan rapikan.
 *
 * @param array<string, mixed> $query
 * @return array{cari: string, kategori: string}
 */
function barang_filter_input(array $query): array
{
    return [
        'cari'     => trim((string)($query['cari'] ?? '')),
        'kategori' => trim((string)($query['kategori'] ?? '')),
    ];
}

/**
 * Susun SQL daftar barang beserta parameter prepared statement.
 *
 * @return array{sql: string, params: array<int, string>}
 */
function barang_filter_query(string $cari, string $kategori): array
{
    $sql = 'SELECT * FROM barang WHERE 1=1';
    $params = [];

    if ($cari !== '') {
        $sql .= ' AND (kode_barang LIKE ? OR nama_barang LIKE ?)';
        $params[] = '%' . $cari . '%';
        $params[] = '%' . $cari . '%';
    }

    if ($kategori !== '') {
        $sql .= ' AND kategori = ?';
        $params[] = $kategori;
    }

    $sql .= ' ORDER BY id DESC';

    return ['sql' => $sql, 'params' => $params];
}

/**
 * Daftar kategori unik untuk dropdown filter.
 *
 * @return array<int, string>
 */
function barang_kategori_unik(): array
{
    $stmt = db()->query(
        "SELECT DISTINCT kategori FROM barang WHERE kategori IS NOT NULL AND kategori != '' ORDER BY kategori ASC"
    );

    return $stmt->fetchAll(PDO::FETCH_COLUMN);
}

/**
 * Ringkasan stok dan nilai aset dari daftar barang.
 *
 * @param array<int, array<string, mixed>> $daftarBarang
 * @return array{total_item: int, total_stok: int, total_aset: float, stok_kritis: int}
 */
function barang_statistik(array $daftarBarang): array
{
    $totalStok = 0;
    $totalAset = 0;
    $stokKritis = 0;

    foreach ($daftarBarang as $barang) {
        $stok = (int)$barang['stok'];
        $totalStok += $stok;
        $totalAset += ((float)$barang['harga_beli'] * $stok);
        if ($stok <= STOK_MINIMUM_DEFAULT) {
            $stokKritis++;
        }
    }

    return [
        'total_item' => count($daftarBarang),
        'total_stok' => $totalStok,
        'total_aset' => $totalAset,
        'stok_kritis' => $stokKritis,
    ];
}

/**
 * Pesan notifikasi dari query string ($_GET).
 *
 * @param array<string, mixed> $query
 * @return array{pesan: string, tipe: string}
 */
function barang_pesan(array $query): array
{
    $pesan = '';
    $tipe = 'ok';

    if (isset($query['pesan'])) {
        if ($query['pesan'] === 'berhasil_tambah') {
            $pesan = 'Barang baru berhasil ditambahkan!';
        } elseif ($query['pesan'] === 'berhasil_ubah') {
            $pesan = 'Data barang berhasil diperbarui!';
        } elseif ($query['pesan'] === 'berhasil_hapus') {
            $pesan = 'Data barang berhasil dihapus!';
        }
    }

    if (isset($query['error'])) {
        $tipe = 'err';
        if ($query['error'] === 'tidak_ditemukan') {
            $pesan = 'Data barang tidak ditemukan.';
        } elseif ($query['error'] === 'akses_ditolak') {
            $pesan = 'Aksi ditolak: hanya Owner yang berhak melakukan tindakan tersebut.';
        } else {
            $pesan = 'Terjadi kesalahan sistem.';
        }
    }

    return ['pesan' => $pesan, 'tipe' => $tipe];
}
