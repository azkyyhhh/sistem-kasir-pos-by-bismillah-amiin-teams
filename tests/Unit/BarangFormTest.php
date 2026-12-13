<?php

declare(strict_types=1);

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;

require_once dirname(__DIR__, 2) . '/backend/barang_form.php';

final class BarangFormTest extends TestCase
{
    public function testInputUsesConsistentDefaults(): void
    {
        $input = barang_form_input([]);

        $this->assertSame('', $input['kode_barang']);
        $this->assertSame('', $input['nama_barang']);
        $this->assertSame(0, $input['kategori_id']);
        $this->assertSame('pcs', $input['satuan']);
        $this->assertSame('0', $input['harga_beli']);
        $this->assertSame('0', $input['harga_jual']);
        $this->assertSame('0', $input['stok']);
    }

    public function testInputTrimsAndCastsValues(): void
    {
        $input = barang_form_input([
            'kode_barang' => '  BRG-001 ',
            'nama_barang' => ' Beras ',
            'kategori_id' => '3',
            'satuan'      => '',
            'harga_beli'  => ' 1.000,50 ',
            'harga_jual'  => ' 2.000 ',
            'stok'        => ' 7 ',
        ]);

        $this->assertSame('BRG-001', $input['kode_barang']);
        $this->assertSame('Beras', $input['nama_barang']);
        $this->assertSame(3, $input['kategori_id']);
        $this->assertSame('pcs', $input['satuan']);
        $this->assertSame('1.000,50', $input['harga_beli']);
        $this->assertSame('2.000', $input['harga_jual']);
        $this->assertSame('7', $input['stok']);
    }

    public function testNilaiParsesMoneyAndStock(): void
    {
        $nilai = barang_form_nilai([
            'harga_beli' => '1.000,50',
            'harga_jual' => '2500',
            'stok'       => '7',
        ]);

        $this->assertEqualsWithDelta(1000.5, $nilai['harga_beli'], 0.00001);
        $this->assertEqualsWithDelta(2500.0, $nilai['harga_jual'], 0.00001);
        $this->assertSame(7, $nilai['stok']);
    }

    public function testValidasiRejectsInvalidCsrf(): void
    {
        $input = $this->validInput();
        $nilai = barang_form_nilai($input);

        $this->assertSame(
            'Sesi tidak valid, silakan muat ulang halaman.',
            barang_form_validasi($input, $nilai, false)
        );
    }

    public function testValidasiRejectsEmptyRequiredFields(): void
    {
        $input = $this->validInput(['kode_barang' => '', 'nama_barang' => '']);
        $nilai = barang_form_nilai($input);

        $this->assertSame(
            'Kode barang dan nama barang wajib diisi.',
            barang_form_validasi($input, $nilai, true)
        );
    }

    public function testValidasiRejectsNegativeValues(): void
    {
        $input = $this->validInput(['harga_beli' => '-1']);
        $nilai = barang_form_nilai($input);

        $this->assertSame(
            'Harga dan stok tidak boleh bernilai negatif.',
            barang_form_validasi($input, $nilai, true)
        );
    }

    public function testValidasiRejectsUnknownSatuan(): void
    {
        $input = $this->validInput(['satuan' => 'bks']);
        $nilai = barang_form_nilai($input);

        $this->assertSame(
            'Satuan tidak valid. Pilih satuan yang tersedia.',
            barang_form_validasi($input, $nilai, true)
        );
    }

    public function testValidasiRejectsMissingKategori(): void
    {
        $input = $this->validInput(['kategori_id' => '']);
        $nilai = barang_form_nilai($input);

        $this->assertSame(
            'Kategori wajib dipilih.',
            barang_form_validasi($input, $nilai, true)
        );
    }

    public function testValidasiAcceptsCompleteInput(): void
    {
        $input = $this->validInput();
        $nilai = barang_form_nilai($input);

        $this->assertNull(barang_form_validasi($input, $nilai, true));
    }

    /**
     * @param array<string, mixed> $overrides
     * @return array<string, mixed>
     */
    private function validInput(array $overrides = []): array
    {
        return array_merge([
            'kode_barang' => 'BRG-001',
            'nama_barang' => 'Beras',
            'kategori_id' => '1',
            'satuan'      => 'pcs',
            'harga_beli'  => '1000',
            'harga_jual'  => '1500',
            'stok'        => '5',
        ], $overrides);
    }
}
