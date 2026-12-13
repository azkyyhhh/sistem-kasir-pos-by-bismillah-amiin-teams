<?php

// Logika pencarian, ringkasan, dan pesan notifikasi halaman barang.php.

/**
 * Ambil parameter filter dari query string dan rapikan.
 *
 * @param array<string, mixed> $query
 * @return array{cari: string, kategori_id: int, kategori: string, status: string, sort: string}
 */
function barang_filter_input(array $query): array
{
    $status = (string)($query['status'] ?? 'all');
    if (!in_array($status, ['all', 'menipis', 'habis'], true)) {
        $status = 'all';
    }

    $sort = (string)($query['sort'] ?? 'terbaru');
    if (!in_array($sort, ['terbaru', 'stok_asc', 'nama_asc', 'harga_desc'], true)) {
        $sort = 'terbaru';
    }

    return [
        'cari'        => trim((string)($query['cari'] ?? '')),
        'kategori_id' => (int)($query['kategori_id'] ?? 0),
        'kategori'    => trim((string)($query['kategori'] ?? '')),
        'status'      => $status,
        'sort'        => $sort,
    ];
}

/**
 * Susun SQL daftar barang beserta parameter prepared statement.
 *
 * @param array{cari: string, kategori_id: int, kategori: string, status: string, sort: string} $filter
 * @return array{sql: string, params: array<int, int|string>}
 */
function barang_filter_query(array $filter): array
{
    $sql = "SELECT b.*, COALESCE(k.nama, b.kategori, 'Umum') AS nama_kategori
            FROM barang b
            LEFT JOIN kategori k ON k.id = b.kategori_id
            WHERE b.is_aktif = true";
    $params = [];

    if ($filter['cari'] !== '') {
        $sql .= " AND (
            COALESCE(b.kode_barang, b.kode, '') ILIKE ?
            OR COALESCE(b.barcode, '') ILIKE ?
            OR COALESCE(b.nama_barang, b.nama, '') ILIKE ?
            OR COALESCE(b.merek, '') ILIKE ?
        )";
        $like = '%' . $filter['cari'] . '%';
        array_push($params, $like, $like, $like, $like);
    }

    if ($filter['kategori_id'] > 0) {
        $sql .= ' AND b.kategori_id = ?';
        $params[] = $filter['kategori_id'];
    } elseif ($filter['kategori'] !== '') {
        $sql .= ' AND COALESCE(k.nama, b.kategori) = ?';
        $params[] = $filter['kategori'];
    }

    if ($filter['status'] === 'menipis') {
        $sql .= ' AND b.stok > 0 AND b.stok <= (CASE WHEN b.stok_minimum > 0'
            . ' THEN b.stok_minimum ELSE ' . STOK_MINIMUM_DEFAULT . ' END)';
    } elseif ($filter['status'] === 'habis') {
        $sql .= ' AND b.stok <= 0';
    }

    if ($filter['sort'] === 'stok_asc') {
        $sql .= ' ORDER BY b.stok ASC, b.id DESC';
    } elseif ($filter['sort'] === 'nama_asc') {
        $sql .= ' ORDER BY COALESCE(b.nama_barang, b.nama) ASC';
    } elseif ($filter['sort'] === 'harga_desc') {
        $sql .= ' ORDER BY b.harga_jual DESC';
    } else {
        $sql .= ' ORDER BY b.id DESC';
    }

    return ['sql' => $sql, 'params' => $params];
}

/**
 * Ringkasan global barang aktif: total, menipis, habis.
 *
 * @return array{total: int, menipis: int, habis: int}
 */
function barang_ringkasan(): array
{
    $summary = db()->query(
        "SELECT
            COUNT(*) AS total,
            COUNT(*) FILTER (WHERE stok > 0 AND stok <= (CASE WHEN stok_minimum > 0
                THEN stok_minimum ELSE " . STOK_MINIMUM_DEFAULT . " END)) AS menipis,
            COUNT(*) FILTER (WHERE stok <= 0) AS habis
         FROM barang WHERE is_aktif = true"
    )->fetch();

    return [
        'total'   => (int)($summary['total'] ?? 0),
        'menipis' => (int)($summary['menipis'] ?? 0),
        'habis'   => (int)($summary['habis'] ?? 0),
    ];
}

/**
 * Daftar kategori beserta jumlah produk aktif.
 *
 * @return array<int, array<string, mixed>>
 */
function barang_kategori_list(): array
{
    return db()->query(
        "SELECT k.id, k.nama, COUNT(b.id) AS jml
         FROM kategori k
         LEFT JOIN barang b ON b.kategori_id = k.id AND b.is_aktif = true
         GROUP BY k.id, k.nama
         ORDER BY k.nama ASC"
    )->fetchAll();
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
        } elseif ($query['pesan'] === 'berhasil_restok') {
            $pesan = 'Stok barang masuk berhasil dicatat!';
        }
    }

    if (isset($query['error'])) {
        $tipe = 'err';
        if ($query['error'] === 'tidak_ditemukan') {
            $pesan = 'Data barang tidak ditemukan.';
        } elseif ($query['error'] === 'akses_ditolak') {
            $pesan = 'Aksi ditolak: hanya Owner yang berhak.';
        } else {
            $pesan = 'Terjadi kesalahan sistem.';
        }
    }

    return ['pesan' => $pesan, 'tipe' => $tipe];
}

/**
 * Bangun URL halaman stok dengan filter yang sedang aktif.
 *
 * @param array<string, mixed> $overrides
 */
function barang_build_stok_url(array $overrides = []): string
{
    $query = array_merge([
        'cari'        => $_GET['cari'] ?? '',
        'kategori_id' => $_GET['kategori_id'] ?? '',
        'status'      => $_GET['status'] ?? 'all',
        'sort'        => $_GET['sort'] ?? 'terbaru',
    ], $overrides);

    $query = array_filter(
        $query,
        static fn ($value) => $value !== '' && $value !== null && $value !== 'all' && $value !== 0
    );

    return 'barang.php' . ($query ? '?' . http_build_query($query) : '');
}
