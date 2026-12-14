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
        $this->assertSame(0, $filter['kategori_id']);
        $this->assertSame('all', $filter['status']);
        $this->assertSame('terbaru', $filter['sort']);
    }

    public function testFilterInputSanitizesEnumValues(): void
    {
        $filter = barang_filter_input(['status' => 'ngawur', 'sort' => 'ngawur']);

        $this->assertSame('all', $filter['status']);
        $this->assertSame('terbaru', $filter['sort']);
    }

    public function testFilterQueryWithoutFilters(): void
    {
        $query = barang_filter_query(barang_filter_input([]));

        $this->assertStringContainsString('FROM barang b', $query['sql']);
        $this->assertStringContainsString('ORDER BY b.id DESC', $query['sql']);
        $this->assertSame([], $query['params']);
    }

    public function testFilterQueryWithSearchAndKategori(): void
    {
        $query = barang_filter_query(barang_filter_input(['cari' => 'beras', 'kategori_id' => '3']));

        $this->assertStringContainsString('ILIKE ?', $query['sql']);
        $this->assertStringContainsString(' AND b.kategori_id = ?', $query['sql']);
        $this->assertSame(['%beras%', '%beras%', '%beras%', '%beras%', 3], $query['params']);
    }

    public function testFilterQueryStatusMenipisAndSort(): void
    {
        $query = barang_filter_query(barang_filter_input(['status' => 'menipis', 'sort' => 'stok_asc']));

        $this->assertStringContainsString(
            'b.stok <= (CASE WHEN b.stok_minimum > 0 THEN b.stok_minimum ELSE ' . STOK_MINIMUM_DEFAULT,
            $query['sql']
        );
        $this->assertStringContainsString('ORDER BY b.stok ASC', $query['sql']);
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

        $this->assertSame('Aksi ditolak: hanya Owner yang berhak.', $notifikasi['pesan']);
        $this->assertSame('err', $notifikasi['tipe']);
    }

    public function testPesanKosong(): void
    {
        $notifikasi = barang_pesan([]);

        $this->assertSame('', $notifikasi['pesan']);
        $this->assertSame('ok', $notifikasi['tipe']);
    }

    public function testBuildStokUrlMembuangFilterDefault(): void
    {
        $_GET = ['cari' => 'beras'];

        $this->assertSame('barang.php?cari=beras&sort=terbaru', barang_build_stok_url());
        $this->assertSame(
            'barang.php?cari=beras&status=menipis&sort=terbaru',
            barang_build_stok_url(['status' => 'menipis'])
        );

        $_GET = [];
    }
}
