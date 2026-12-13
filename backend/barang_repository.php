<?php

// Operasi simpan/perbarui barang dan pemetaan pesan error database.

require_once __DIR__ . '/barang_form.php';

/**
 * Terjemahkan SQLSTATE dari database menjadi pesan yang bisa dibaca pengguna.
 *
 * @param string $aksi 'simpan' atau 'perbarui'
 */
function barang_error_message(string $sqlState, string $aksi, string $kodeBarang, string $detail): string
{
    $kataKerja = $aksi === 'simpan' ? 'menyimpan' : 'memperbarui';

    if ($sqlState === '23502') {
        return 'Gagal ' . $kataKerja . ' barang: ada kolom wajib yang kosong (' . $detail . ')';
    }
    if ($sqlState === '22P02') {
        return 'Gagal ' . $kataKerja . ' barang: nilai tidak valid (' . $detail . ')';
    }
    if ($sqlState === '23505' || ($aksi === 'simpan' && $sqlState === '23000')) {
        // e() dipertahankan agar output persis sama dengan kode lama.
        return $aksi === 'simpan'
            ? 'Kode barang "' . e($kodeBarang) . '" sudah ada. Gunakan kode lain.'
            : 'Kode barang "' . e($kodeBarang) . '" sudah digunakan oleh barang lain.';
    }

    return 'Gagal ' . $kataKerja . ' barang: ' . $detail;
}

/**
 * Simpan barang baru.
 *
 * @param array<string, mixed> $input
 * @param array<string, mixed> $nilai
 * @return array{error: string|null}
 */
function barang_simpan_baru(array $input, array $nilai): array
{
    try {
        $kategoriRow = barang_form_kategori((int)$input['kategori_id']);
        if (!$kategoriRow) {
            return ['error' => 'Kategori tidak valid. Pilih kategori yang tersedia.'];
        }

        $stmt = db()->prepare(
            'INSERT INTO barang (kategori_id, kode_barang, nama_barang, kategori, harga_beli, harga_jual, stok, satuan)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
        );
        $stmt->execute([
            $input['kategori_id'],
            $input['kode_barang'],
            $input['nama_barang'],
            $kategoriRow['nama'],
            $nilai['harga_beli'],
            $nilai['harga_jual'],
            $nilai['stok'],
            $input['satuan'],
        ]);

        return ['error' => null];
    } catch (PDOException $ex) {
        return [
            'error' => barang_error_message(
                (string)$ex->getCode(),
                'simpan',
                (string)$input['kode_barang'],
                $ex->getMessage()
            ),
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
function barang_perbarui(int $id, array $input, array $nilai): array
{
    try {
        $cekKode = db()->prepare('SELECT id FROM barang WHERE kode_barang = ? AND id != ? LIMIT 1');
        $cekKode->execute([$input['kode_barang'], $id]);
        if ($cekKode->fetch()) {
            return [
                'error' => 'Kode barang "' . e((string)$input['kode_barang'])
                    . '" sudah digunakan oleh barang lain.',
            ];
        }

        $kategoriRow = barang_form_kategori((int)$input['kategori_id']);
        if (!$kategoriRow) {
            return ['error' => 'Kategori tidak valid. Pilih kategori yang tersedia.'];
        }

        $upStmt = db()->prepare(
            'UPDATE barang
             SET kategori_id = ?, kode_barang = ?, nama_barang = ?, kategori = ?, harga_beli = ?, harga_jual = ?, stok = ?, satuan = ?
             WHERE id = ?'
        );
        $upStmt->execute([
            $input['kategori_id'],
            $input['kode_barang'],
            $input['nama_barang'],
            $kategoriRow['nama'],
            $nilai['harga_beli'],
            $nilai['harga_jual'],
            $nilai['stok'],
            $input['satuan'],
            $id,
        ]);

        return ['error' => null];
    } catch (PDOException $ex) {
        return [
            'error' => barang_error_message(
                (string)$ex->getCode(),
                'perbarui',
                (string)$input['kode_barang'],
                $ex->getMessage()
            ),
        ];
    }
}
