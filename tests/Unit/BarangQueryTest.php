<?php

declare(strict_types=1);

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;

require_once dirname(__DIR__, 2) . '/backend/barang_query.php';

final class BarangQueryTest extends TestCase
{
    public function testFilterInputTrimsValues(): void
    {
        $filter = barang_filter_input(['cari' => '  beras ', 'kategori' => ' Sembako ']);

        $this->assertSame('beras', $filter['cari']);
        $this->assertSame('Sembako', $filter['kategori']);
    }

    public function testFilterInputUsesEmptyDefaults(): void
    {
        $filter = barang_filter_input([]);

        $this->assertSame('', $filter['cari']);
        $this->assertSame('', $filter['kategori']);
    }

    public function testFilterQueryWithoutFilters(): void
    {
        $query = barang_filter_query('', '');

        $this->assertSame('SELECT * FROM barang WHERE 1=1 ORDER BY id DESC', $query['sql']);
        $this->assertSame([], $query['params']);
    }

    public function testFilterQueryWithSearchAndKategori(): void
    {
        $query = barang_filter_query('beras', 'Sembako');

        $this->assertStringContainsString(' AND (kode_barang LIKE ? OR nama_barang LIKE ?)', $query['sql']);
        $this->assertStringContainsString(' AND kategori = ?', $query['sql']);
        $this->assertSame(['%beras%', '%beras%', 'Sembako'], $query['params']);
    }

    public function testStatistikCountsStokAndKritis(): void
    {
        $statistik = barang_statistik([
            ['stok' => 3, 'harga_beli' => 1000],
            ['stok' => 5, 'harga_beli' => 1000],
            ['stok' => 10, 'harga_beli' => 1000],
        ]);

        $this->assertSame(3, $statistik['total_item']);
        $this->assertSame(18, $statistik['total_stok']);
        $this->assertEqualsWithDelta(18000.0, $statistik['total_aset'], 0.00001);
        $this->assertSame(2, $statistik['stok_kritis']);
    }

    public function testStatistikBatasStokKritisMengikutiKonstanta(): void
    {
        $statistik = barang_statistik([
            ['stok' => STOK_MINIMUM_DEFAULT, 'harga_beli' => 0],
            ['stok' => STOK_MINIMUM_DEFAULT + 1, 'harga_beli' => 0],
        ]);

        $this->assertSame(1, $statistik['stok_kritis']);
    }

    public function testPesanBerhasil(): void
    {
        $notifikasi = barang_pesan(['pesan' => 'berhasil_tambah']);

        $this->assertSame('Barang baru berhasil ditambahkan!', $notifikasi['pesan']);
        $this->assertSame('ok', $notifikasi['tipe']);
    }

    public function testPesanError(): void
    {
        $notifikasi = barang_pesan(['error' => 'akses_ditolak']);

        $this->assertSame('Aksi ditolak: hanya Owner yang berhak melakukan tindakan tersebut.', $notifikasi['pesan']);
        $this->assertSame('err', $notifikasi['tipe']);
    }

    public function testPesanKosong(): void
    {
        $notifikasi = barang_pesan([]);

        $this->assertSame('', $notifikasi['pesan']);
        $this->assertSame('ok', $notifikasi['tipe']);
    }
}
