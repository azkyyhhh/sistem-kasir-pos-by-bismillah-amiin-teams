# Hasil Testing — Fitur CRUD Tambah Data Barang Baru

> Dibuat berdasarkan testing menyeluruh (read-only + transaksi rollback). **Tidak ada perubahan database** dan tidak ada data uji yang tertinggal. Skrip test sementara berada di folder temp di luar repo.

- **Tanggal:** 2026-11-30
- **Cakupan:** `tambah_barang.php`, `edit_barang.php`, `config.php`, konformitas skema, fitur CRUD (`tambah_barang.php`, `edit_barang.php`, `backend/hapus_barang.php`, `barang.php`)
- **Environment:** PHP 8.0.30, `pdo_pgsql`, Supabase PostgreSQL, OpenCode v2.4.2, MCP `supabase` `connected`

---

## 1. Konteks & bug yang dilaporkan

Error awal:

```
Gagal menyimpan barang: SQLSTATE[23502]: Not null violation: 7
ERROR: null value in column "kategori_id" of relation "barang" violates not-null constraint
DETAIL: Failing row contains (..., kategori_id=null, ..., kategori='Sembako', ...)
```

Plus permintaan: **harga beli & harga jual boleh angka apa pun, tidak harus kelipatan 100.**

**Akar masalah** (terverifikasi read-only):
- `tambah_barang.php` `INSERT INTO barang (kode_barang, nama_barang, kategori, harga_beli, harga_jual, stok, satuan)` **tidak mengisi `kategori_id`**. Kategori hanya masuk kolom teks `kategori`.
- DB live `barang.kategori_id integer NOT NULL` **tanpa default**, FK `barang_kategori_id_fkey → kategori(id)`.
- Trigger `trg_sync_barang_columns` hanya menyinkronkan `kode↔kode_barang` & `nama↔nama_barang`, **tidak** `kategori_id`.
- Repo `supabase_schema.sql` **tidak cocok** dengan DB live (tidak ada `kategori_id`, tidak membuat tabel `kategori`, dll.).
- **Harga kelipatan 100:** `<input type="number" step="100">`.
- **Sanitasi harga rusak:** `(float)str_replace(['.', ','], ['', '.'], $v)` menghapus titik → `100.50`→`10050`, `1.5`→`15`.
- `catch` mengecek `'23000'`, tapi PostgreSQL pakai `'23502'`/`'23505'` → pesan SQLSTATE mentah.

---

## 2. Perbaikan yang diterapkan (kode, bukan database)

**`tambah_barang.php`**
- `kategori_id` diisi; `<select name="kategori_id" required>` dari `SELECT id,nama FROM kategori ORDER BY nama`; wajib `>0`; verifikasi `SELECT id,nama FROM kategori WHERE id=?`; `kategori` teks = `kategori.nama`.
- `INSERT INTO barang (kategori_id, kode_barang, nama_barang, kategori, harga_beli, harga_jual, stok, satuan) VALUES (...8...)`.
- harga → `parse_money()`; tolak negatif; `step="100"`→`step="any"`; `min="0"`.
- error `catch` `(string)$ex->getCode()`; `23505|23000`, `23502`, `22P02`.
- **Satuan:** `<select name="satuan" required>` dari `SATUAN_OPTIONS` (bukan tabel/kolom `satuan_id`), `''`→`pcs`, validasi `in_array($satuan, SATUAN_OPTIONS, true)`.

**`edit_barang.php`**
- kategori `<select name="kategori_id">`; `UPDATE ... SET kategori_id=?, kategori=?`; verifikasi FK; kategori wajib.
- harga → `parse_money()`; `step="100"`→`step="any"`; hapus `(int)$harga_beli/(int)$harga_jual` di `value=`; tolak negatif; error mapping `23505/23502/22P02`.
- **Satuan:** `<select name="satuan" required>` dari `SATUAN_OPTIONS`, `''`→`pcs`, validasi `in_array(...)`; opsi terpilih mengikuti `barang.satuan` saat ini.

**`config.php`**
- `parse_money(string $v): float` (trim, buang spasi/NBSP, dukung desimal `.`/`,`, kombinasi ribuan, `(float)`, `is_finite`, kosong→0).
- `const SATUAN_OPTIONS = ['pcs','kg','botol','dus']` — menyamai enum `satuan_barang` di DB.

**`backend/hapus_barang.php`** & **`barang.php`**: tidak diubah.

**Tidak ada:** migration/`apply_migration`, perubahan schema DB, `INSERT/UPDATE/DELETE` manual ke DB, commit.

---

## 3. Yang diuji

**Statis:** `php -l` bersih (`tambah_barang.php`, `edit_barang.php`, `config.php`). *(Repo tidak punya test framework: tidak ada `composer.json`, PHPUnit, `tests/`.)*

**Skema konformitas (read-only):** `information_schema.*`, `pg_constraint`, `pg_trigger`, `pg_proc`, `pg_enum`, MCP supabase; bandingkan `supabase_schema.sql`.

**CRUD dalam transaksi + ROLLBACK** (tidak persisten):
- **Create** valid; `kategori_id` NULL→`23502`; `kategori_id` invalid→`23503`; `kode` duplikat→`23505`; `satuan=''`→`22P02`; `satuan='bks'`→`22P02`; harga negatif (DB izin, app menolak); `kategori` resolve nama; `kode↔kode_barang`, `nama↔nama_barang` sync.
- **Read** list + filter `kategori`.
- **Update** `kategori_id`+`kategori`+harga+`satuan`; `kode_barang` change; `nama_barang` change.
- **Delete** barang; `kategori` referenced→`ON DELETE RESTRICT` `23503`.
- `kategori ON DELETE RESTRICT`.
- **Unit `parse_money`.**

**Satuan (render + validasi app-level, tanpa menulis DB):**
- **Render** `tambah_barang.php` & `edit_barang.php` sebagai sesi owner: `<select name="satuan">` muncul, 4 opsi `pcs/kg/botol/dus`, **tidak ada** `-- Pilih satuan --` / `Belum ada satuan di database.`, dan halaman edit memilih satuan barang saat ini.
- **POST** `tambah_barang.php`: `satuan=bks` ditolak ("Satuan tidak valid"); `satuan=''`→`pcs`; `kg`/`dus` diterima.
- **POST** `edit_barang.php`: `satuan=bks` ditolak; `botol` diterima.
- Tidak ada baris uji tertinggal (`SELECT count(*) ... kode_barang='TEST-SATUAN'` = **0**).

**Hasil:** `PASS=14 FAIL=0`, `parse_money all 12`, **satuan render `PASS=2`, satuan POST `PASS=6`**, `persisted temp rows: 0`.

**Read-only counts (barang=182):** `kategori_id IS NULL=0`, kategori_id invalid=0, `kode IS NULL=0`, `nama IS NULL=0`, `kode!=kode_barang=0`, **`nama!=nama_barang=1`**, `kategori!=kategori.nama=0`, `kategori NULL=0`, `satuan NULL=0`. `satuan` dipakai: `pcs`,`kg`,`botol`.

---

## 4. DAFTAR YANG TIDAK SESUAI

### A. Bug utama — **sudah diperbaiki & diuji**
1. `kategori_id NOT NULL` `23502` (`kategori_id` tidak diisi).
2. Harga `step="100"` + sanitasi desimal rusak; sekarang angka apa pun ≥ 0, tidak kelipatan 100.
3. `catch` `'23000'`→`23505` + `23502`/`22P02`.
4. **Satuan kosong** (`-- Pilih satuan --` + `Belum ada satuan di database.`): markup lama memakai `$satuanOptions`/`$satuan_id` yang tak pernah diisi, `name="satuan_id"`, dan `<opteion` typo. Sekarang `SATUAN_OPTIONS` statis, `name="satuan"`, `''`→`pcs`, validasi `in_array`. Render + POST sudah diuji (`PASS=2` + `PASS=6`).

### B. Tidak sesuai yang **masih tersisa** (tidak diubah)

**Skema DB vs repo vs aplikasi**
1. **Repo `supabase_schema.sql` tidak cocok DB live.** 10 vs 18 kolom; tidak membuat `kategori`; tidak `kategori_id`; `kategori NOT NULL`; `kode_barang NOT NULL`; `satuan VARCHAR(20)`; tidak `kode`/`nama`; tidak trigger; tidak FK `barang_kategori_id_fkey`; `kategori_nama_key`; `kode UNIQUE`; `barang_barcode_key`. DB baru dari repo schema **tidak jalan**.
2. **`satuan`:** enum `satuan_barang = pcs,kg,botol,dus`. Aplikasi sekarang hanya menampilkan 4 nilai itu (sesuai enum), jadi satuan lama seperti `bks/sak/pouch/renceng` **tidak bisa dipilih**; menambah satuan baru butuh perubahan schema/enum (di luar scope). Repo `supabase_schema.sql` masih `VARCHAR(20)` — tidak cocok dengan enum live. Tidak ada CRUD master satuan.
3. **`kategori`:** `kategori(id,nama)`, `kategori_nama_key UNIQUE`, NOT NULL; **5 baris** (`Alat Mandi / Cuci`, `Mie Instan`, `Kebutuhan Rumah`, `Obat-obatan (Bebas / OTC)`, `Rokok`); **`Sembako`/`Makanan`/... tidak ada**; **tidak ada kategori CRUD**; repo schema tidak tahu `kategori`. *(Live `barang.kategori`==`kategori.nama`, `kategori_id` valid.)*
4. **`stok`:** DB `numeric`, repo `INT`, app `(int)$stok`. Stok pecahan tak bisa; `stok_minimum` tidak diatur.
5. **`kode`/`nama` NOT NULL nyata vs legacy yang dibaca app.** `kode`+`kode_barang`, `nama`+`nama_barang`; app membaca/menulis `kode_barang`/`nama_barang`; `kode`/`nama` diisi trigger hanya sekali.

**Trigger `trg_sync_barang_columns`**
6. Sinkronisasi hanya sekali & satu arah: `COALESCE`. `ON INSERT`→sync; `ON UPDATE` target non-NULL→**tidak**. `edit_barang.php` ubah `kode_barang`→**`kode` (UNIQUE) tidak ikut**; ubah `nama_barang`→**`nama` (NOT NULL) tidak ikut**. (1 baris live `nama!=nama_barang`.) `kategori` tidak disentuh trigger.

**Keunikan / duplikat**
7. Unique `barang_kode_key UNIQUE(kode)`, app cek duplikat `kode_barang`. `kode` tak di-update; `kode_barang` tak unique; pre-check ≠ `kode`; bisa `23505`/`kode` stale/`kode_barang` duplikat.
8. `barang_barcode_key UNIQUE(barcode)`, form "Kode Barang / Barcode"→`kode_barang`, `barcode` kosong.
9. `kategori_id NOT NULL` + FK `ON UPDATE CASCADE ON DELETE RESTRICT`. App cek `kategori` lalu `INSERT/UPDATE` **tidak atomic**.

**Error handling**
10. **`SQLSTATE 23503` (FK) tidak dipetakan** (`kategori_id` invalid; `kategori` referenced; race). (dipetakan `23505/23000`, `23502`, `22P02`.)
11. Jika ada input client lama mengirim satuan di luar enum, app menolak lebih awal ("Satuan tidak valid") sehingga tidak sampai `22P02`; pesan DB `22P02` hanya untuk jalur non-form.
12. DB `numeric` **tidak** `CHECK` harga≥0; negatif ditolak app; raw `23502` mungkin kolom lain.

**Parsing angka / harga**
13. `parse_money('1.000')`→`1.0`, `parse_money('1,000')`→`1.0`, **bukan `1000`** (Indonesia `1.000`=1000). Kombinasi `1.000,50`/`1,000.50`→`1000.5`. `type=number`+`step=any`. `min=0`. DB numeric. **tidak kelipatan 100** ✔.
14. `min="0"`/`type=number` hanya klien; server cek.
15. `harga_beli`/`harga_jual` default `'0'`.

**CRUD lain (tidak diubah scope)**
16. `hapus_barang.php`: `DELETE FROM barang WHERE id=?`, CSRF, POST; `kategori ON DELETE RESTRICT`; tidak cek `detail_penjualan` dll.
17. `barang.php`: membaca `kode_barang`/`nama_barang`/`kategori`; filter `kategori` `DISTINCT`; pencarian `kode_barang`/`nama_barang LIKE`; bukan `kode`/`nama`.

### C. Belum diuji / keterbatasan
- Tidak ada test framework repo; test = temp + rollback, bukan test persisten.
- **Tidak ada E2E HTTP penuh**: server `localhost:8000` tidak listening setelah restart; tidak login **owner** + **CSRF** end-to-end; tidak ada browser MCP. Verifikasi DB langsung + MCP read-only.
- **Race conditions** tidak diuji (#9/#10).
- Server PHP `localhost:8000` perlu dijalankan ulang (mis. `php -S 127.0.0.1:8000`).

---

## 5. Catatan lingkungan
- MCP `supabase` `✓ connected`; Supabase `project_ref=afgitvqdnfjabsousirf`.
- Perintah `&&` tidak didukung PowerShell ini; `php -l` dijalankan terpisah.
- Temp test di `C:\Users\CJIF\AppData\Local\Temp\opencode\` (di luar repo).
