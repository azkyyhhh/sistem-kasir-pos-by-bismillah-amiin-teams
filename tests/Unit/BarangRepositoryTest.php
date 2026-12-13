<?php

declare(strict_types=1);

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;

require_once dirname(__DIR__, 2) . '/backend/barang_repository.php';

final class BarangRepositoryTest extends TestCase
{
    public function testDuplicateCode(): void
    {
        $pesan = 'Kode barang atau barcode sudah digunakan oleh barang lain.';

        $this->assertSame($pesan, barang_error_message('23505', 'simpan'));
        $this->assertSame($pesan, barang_error_message('23000', 'simpan'));
        $this->assertSame($pesan, barang_error_message('23505', 'perbarui'));
    }

    public function testReferensiKategoriTidakValid(): void
    {
        $this->assertSame(
            'Referensi kategori tidak valid.',
            barang_error_message('23503', 'simpan')
        );
    }

    public function testKolomWajibKosong(): void
    {
        $pesan = 'Terdapat kolom wajib yang masih kosong.';

        $this->assertSame($pesan, barang_error_message('23502', 'simpan'));
        $this->assertSame($pesan, barang_error_message('23502', 'perbarui'));
    }

    public function testNilaiTidakValid(): void
    {
        $this->assertSame(
            'Format satuan atau angka tidak sesuai dengan aturan database.',
            barang_error_message('22P02', 'simpan')
        );
    }

    public function testSqlStateTakDikenal(): void
    {
        $this->assertSame(
            'Terjadi kesalahan saat menyimpan data barang.',
            barang_error_message('99999', 'simpan')
        );
        $this->assertSame(
            'Terjadi kesalahan saat memperbarui data barang.',
            barang_error_message('99999', 'perbarui')
        );
    }
}
