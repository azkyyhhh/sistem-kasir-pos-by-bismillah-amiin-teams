<?php

// Logika form barang yang dipakai bersama oleh tambah_barang.php dan edit_barang.php.

/**
 * Ambil nilai form dari sumber (biasanya $_POST) dengan default yang konsisten.
 *
 * @param array<string, mixed> $source
 * @return array<string, mixed>
 */
function barang_form_input(array $source): array
{
    $satuan = trim((string)($source['satuan'] ?? 'pcs'));
    if ($satuan === '') {
        $satuan = 'pcs';
    }

    return [
        'kode_barang'  => trim((string)($source['kode_barang'] ?? '')),
        'barcode'      => trim((string)($source['barcode'] ?? '')),
        'nama_barang'  => trim((string)($source['nama_barang'] ?? '')),
        'kategori_id'  => (int)($source['kategori_id'] ?? 0),
        'merek'        => trim((string)($source['merek'] ?? '')),
        'satuan'       => $satuan,
        'harga_beli'   => trim((string)($source['harga_beli'] ?? '0')),
        'harga_jual'   => trim((string)($source['harga_jual'] ?? '0')),
        'stok'         => trim((string)($source['stok'] ?? '0')),
        'stok_minimum' => trim((string)($source['stok_minimum'] ?? '0')),
        'rak'          => trim((string)($source['rak'] ?? '')),
    ];
}

/**
 * Ubah nilai form menjadi angka yang siap disimpan.
 *
 * @param array<string, mixed> $input
 * @return array{harga_beli: float, harga_jual: float, stok: int, stok_minimum: int}
 */
function barang_form_nilai(array $input): array
{
    return [
        'harga_beli'   => parse_money((string)$input['harga_beli']),
        'harga_jual'   => parse_money((string)$input['harga_jual']),
        'stok'         => (int)$input['stok'],
        'stok_minimum' => max(0, (int)($input['stok_minimum'] ?? 0)),
    ];
}

/**
 * Validasi dasar yang sama untuk tambah & edit. Null jika valid.
 *
 * @param array<string, mixed> $input
 * @param array<string, mixed> $nilai
 */
function barang_form_validasi(
    array $input,
    array $nilai,
    bool $csrfValid,
    ?string $uploadError = null
): ?string {
    if (!$csrfValid) {
        return 'Sesi tidak valid, silakan muat ulang halaman.';
    }
    if ($uploadError !== null) {
        return $uploadError;
    }
    if ($input['kode_barang'] === '' || $input['nama_barang'] === '') {
        return 'Kode barang dan nama barang wajib diisi.';
    }
    if ($nilai['harga_beli'] < 0 || $nilai['harga_jual'] < 0 || $nilai['stok'] < 0) {
        return 'Harga dan stok tidak boleh bernilai negatif.';
    }
    if (!in_array($input['satuan'], SATUAN_OPTIONS, true)) {
        return 'Satuan tidak valid. Pilih satuan yang tersedia.';
    }
    if ($input['kategori_id'] <= 0) {
        return 'Kategori wajib dipilih.';
    }

    return null;
}

/**
 * Ambil satu baris kategori berdasarkan id, atau null bila tidak ada.
 *
 * @return array<string, mixed>|null
 */
function barang_form_kategori(int $kategoriId): ?array
{
    $stmt = db()->prepare('SELECT id, nama FROM kategori WHERE id = ? LIMIT 1');
    $stmt->execute([$kategoriId]);
    $row = $stmt->fetch();

    return $row ?: null;
}

/**
 * Daftar kategori untuk dropdown.
 *
 * @return array<int, array<string, mixed>>
 */
function barang_form_kategori_options(): array
{
    try {
        return db()->query('SELECT id, nama FROM kategori ORDER BY nama ASC')->fetchAll();
    } catch (PDOException $e) {
        return [];
    }
}
