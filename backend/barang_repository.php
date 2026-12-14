<?php

// Operasi simpan/perbarui barang dan pemetaan pesan error database.

require_once __DIR__ . '/barang_form.php';

/**
 * Terjemahkan SQLSTATE dari database menjadi pesan yang bisa dibaca pengguna.
 *
 * @param string $aksi 'simpan' atau 'perbarui'
 */
function barang_error_message(string $sqlState, string $aksi): string
{
    if ($sqlState === '23505' || $sqlState === '23000') {
        return 'Kode barang atau barcode sudah digunakan oleh barang lain.';
    }
    if ($sqlState === '23503') {
        return 'Referensi kategori tidak valid.';
    }
    if ($sqlState === '23502') {
        return 'Terdapat kolom wajib yang masih kosong.';
    }
    if ($sqlState === '22P02') {
        return 'Format satuan atau angka tidak sesuai dengan aturan database.';
    }

    return $aksi === 'simpan'
        ? 'Terjadi kesalahan saat menyimpan data barang.'
        : 'Terjadi kesalahan saat memperbarui data barang.';
}

/**
 * Apakah kode barang sudah dipakai baris lain?
 */
function barang_kode_dipakai(string $kode, int $kecualiId): bool
{
    $stmt = db()->prepare(
        'SELECT id FROM barang WHERE (kode_barang = ? OR kode = ?) AND id != ? LIMIT 1'
    );
    $stmt->execute([$kode, $kode, $kecualiId]);

    return (bool)$stmt->fetch();
}

/**
 * Insert satu baris barang.
 *
 * @param array<string, mixed> $input
 * @param array<string, mixed> $nilai
 */
function barang_insert(array $input, array $nilai, string $kategoriNama, ?string $fotoPath = null): void
{
    $stmt = db()->prepare(
        'INSERT INTO barang (kategori_id, kode, kode_barang, barcode, nama, nama_barang, merek, kategori, foto,
                             harga_beli, harga_jual, stok, stok_minimum, rak, satuan)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
    );
    $stmt->execute([
        $input['kategori_id'],
        $input['kode_barang'],
        $input['kode_barang'],
        $input['barcode'] !== '' ? $input['barcode'] : null,
        $input['nama_barang'],
        $input['nama_barang'],
        $input['merek'] !== '' ? $input['merek'] : null,
        $kategoriNama,
        $fotoPath,
        $nilai['harga_beli'],
        $nilai['harga_jual'],
        $nilai['stok'],
        $nilai['stok_minimum'],
        $input['rak'] !== '' ? $input['rak'] : null,
        $input['satuan'],
    ]);
}

/**
 * Update satu baris barang.
 *
 * @param array<string, mixed> $input
 * @param array<string, mixed> $nilai
 */
function barang_update(
    int $id,
    array $input,
    array $nilai,
    string $kategoriNama,
    ?string $fotoPath = null
): void {
    $stmt = db()->prepare(
        'UPDATE barang
         SET kategori_id = ?, kode = ?, kode_barang = ?, barcode = ?, nama = ?, nama_barang = ?, merek = ?,
             kategori = ?, foto = ?, harga_beli = ?, harga_jual = ?, stok = ?, stok_minimum = ?, rak = ?, satuan = ?
         WHERE id = ?'
    );
    $stmt->execute([
        $input['kategori_id'],
        $input['kode_barang'],
        $input['kode_barang'],
        $input['barcode'] !== '' ? $input['barcode'] : null,
        $input['nama_barang'],
        $input['nama_barang'],
        $input['merek'] !== '' ? $input['merek'] : null,
        $kategoriNama,
        $fotoPath,
        $nilai['harga_beli'],
        $nilai['harga_jual'],
        $nilai['stok'],
        $nilai['stok_minimum'],
        $input['rak'] !== '' ? $input['rak'] : null,
        $input['satuan'],
        $id,
    ]);
}

/**
 * Simpan barang baru.
 *
 * @param array<string, mixed> $input
 * @param array<string, mixed> $nilai
 * @return array{error: string|null}
 */
function barang_simpan_baru(array $input, array $nilai, ?string $fotoPath = null): array
{
    try {
        $kategoriRow = barang_form_kategori((int)$input['kategori_id']);
        if (!$kategoriRow) {
            return ['error' => 'Kategori tidak valid. Pilih kategori yang tersedia.'];
        }

        barang_insert($input, $nilai, (string)$kategoriRow['nama'], $fotoPath);

        return ['error' => null];
    } catch (PDOException $ex) {
        return [
            'error' => barang_error_message((string)$ex->getCode(), 'simpan'),
        ];
    }
}

/**
 * Perbarui barang yang sudah ada.
 *
 * @param array<string, mixed> $input
 * @param array<string, mixed> $nilai
 * @return array{error: string|null}
 */
function barang_perbarui(int $id, array $input, array $nilai, ?string $fotoPath = null): array
{
    try {
        if (barang_kode_dipakai((string)$input['kode_barang'], $id)) {
            return [
                'error' => 'Kode barang "' . e((string)$input['kode_barang'])
                    . '" sudah digunakan oleh barang lain.',
            ];
        }

        $kategoriRow = barang_form_kategori((int)$input['kategori_id']);
        if (!$kategoriRow) {
            return ['error' => 'Kategori tidak valid. Pilih kategori yang tersedia.'];
        }

        barang_update($id, $input, $nilai, (string)$kategoriRow['nama'], $fotoPath);

        return ['error' => null];
    } catch (PDOException $ex) {
        return [
            'error' => barang_error_message((string)$ex->getCode(), 'perbarui'),
        ];
    }
}
