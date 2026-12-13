<?php

declare(strict_types=1);

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;

require_once dirname(__DIR__, 2) . '/backend/barang_repository.php';

final class BarangRepositoryTest extends TestCase
{
    public function testDuplicateCodeSaatSimpan(): void
    {
        $this->assertSame(
            'Kode barang "BRG-001" sudah ada. Gunakan kode lain.',
            barang_error_message('23505', 'simpan', 'BRG-001', 'detail')
        );
        $this->assertSame(
            'Kode barang "BRG-001" sudah ada. Gunakan kode lain.',
            barang_error_message('23000', 'simpan', 'BRG-001', 'detail')
        );
    }

    public function testDuplicateCodeSaatPerbarui(): void
    {
        $this->assertSame(
            'Kode barang "BRG-001" sudah digunakan oleh barang lain.',
            barang_error_message('23505', 'perbarui', 'BRG-001', 'detail')
        );
    }

    public function testKode23000SaatPerbaruiJatuhKePesanUmum(): void
    {
        $this->assertSame(
            'Gagal memperbarui barang: detail',
            barang_error_message('23000', 'perbarui', 'BRG-001', 'detail')
        );
    }

    public function testKolomWajibKosong(): void
    {
        $this->assertSame(
            'Gagal menyimpan barang: ada kolom wajib yang kosong (detail)',
            barang_error_message('23502', 'simpan', 'BRG-001', 'detail')
        );
        $this->assertSame(
            'Gagal memperbarui barang: ada kolom wajib yang kosong (detail)',
            barang_error_message('23502', 'perbarui', 'BRG-001', 'detail')
        );
    }

    public function testNilaiTidakValid(): void
    {
        $this->assertSame(
            'Gagal menyimpan barang: nilai tidak valid (detail)',
            barang_error_message('22P02', 'simpan', 'BRG-001', 'detail')
        );
    }

    public function testSqlStateTakDikenal(): void
    {
        $this->assertSame(
            'Gagal menyimpan barang: detail',
            barang_error_message('99999', 'simpan', 'BRG-001', 'detail')
        );
    }
}
