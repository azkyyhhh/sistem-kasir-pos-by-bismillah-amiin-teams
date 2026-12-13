# Laporan Rencana & Progress Sprint 2

**Proyek:** Sistem Kasir (POS) & Manajemen Stok Amanah Store
**Mata kuliah:** Pengembangan Perangkat Lunak
**Fokus sprint:** Coding standard, clean code, dan refactoring
**Repository:** <https://github.com/xradit/sistem-kasir-pos-by-bismillah-amiin-teams>
**Branch kerja:** `sprint2/clean-code-refactor` (berbasis `main` @ `75545f3`)
**Tanggal:** 13 Desember 2026

> Catatan: seluruh tautan commit di bawah memakai hash lokal pada branch ini. Tautan GitHub aktif setelah branch di-push.

---

## A. Rencana

### A.1 Coding standard yang dipilih

| Aspek | Keputusan |
|---|---|
| Standar PHP | **PSR-12** (Extended Coding Style) |
| Linter/formatter | **PHP_CodeSniffer 4.0.4** + `phpcbf` |
| Konfigurasi | `phpcs.xml.dist` (PSR-12, exclude `vendor/`) |
| Test framework | **PHPUnit 9.6** (`phpunit.xml.dist`, `tests/Unit/`) |
| Manajemen dependensi | `composer.json` + `composer.lock` |
| Penamaan | `snake_case` konsisten untuk fungsi/variabel PHP; nama menjelaskan tujuan |
| Struktur | Logika form di `backend/barang_form.php`, query katalog di `backend/barang_query.php`, persistensi di `backend/barang_repository.php` |

Sebelum sprint ini repo belum punya `composer.json`, linter, maupun test framework. Aturan PSR-12 sekarang dapat dijalankan otomatis dengan `phpcs`, dan test dengan `phpunit`.

### A.2 Baseline hasil ukur

Diukur pada `main` @ `75545f3` (kode produksi saja, tanpa `vendor/` dan `tests/`):

| Metrik | Alat | Baseline |
|---|---|---|
| Error coding standard | PHPCS PSR-12 | **64 error** |
| Warning coding standard | PHPCS PSR-12 | **52 warning** |
| Clone duplikasi | jscpd (`min-lines 10`, `min-tokens 70`) | **5 clone, 86 baris (6,21%)** |
| Fungsi terdeteksi | Lizard 1.26.1 | **8 fungsi** |
| NLOC produksi | Lizard | **1.274 baris** |
| Rata-rata CCN | Lizard | **2,9** |
| Fungsi terpanjang | Lizard | **21 baris** (`parse_money`) |
| Syntax | `php -l` | **0 gagal** dari 11 file |

### A.3 Minimal 5 code smell yang diperbaiki

| # | Code smell | Lokasi / bukti | Teknik refactoring | Commit |
|---|---|---|---|---|
| 1 | **Duplicate Code** | `tambah_barang.php` ↔ `edit_barang.php`: 5 clone jscpd (input, validasi, pemetaan error, markup) | Extract Method / Extract Class → `backend/barang_form.php` | `3e31143` |
| 2 | **Long Method** | Blok PHP `barang.php` ±74 baris: query, statistik, dan pesan bercampur | Extract Method → `backend/barang_query.php` | `749ef78` |
| 3 | **Magic Number** | Angka `5` sebagai ambang stok kritis di `dashboard.php` dan `barang.php` | Replace Magic Number with Constant → `STOK_MINIMUM_DEFAULT` | `4319bb3` |
| 4 | **Poor Naming** | `$u`, `$ok`, `$baru`, `$v`, `$n` tidak menjelaskan tujuan | Rename → `$user`, `$kredensialValid`, `$hashBaru`, `$nilai`, `$angka` | `90b0687` |
| 5 | **Deeply Nested Code** | Handler POST tambah/edit: `if` → `try` → `if/else` → `catch` berlapis, ditambah rantai pemetaan error | Extract Method + Guard Clauses → `backend/barang_repository.php` | `7eb08fd`, `a4ef806` |

Bonus perbaikan: formatting PSR-12 dan normalisasi line ending (`.gitattributes`) pada commit `aede571`.

### A.4 Usulan pembagian tugas

> Usulan berdasarkan author pada riwayat git; silakan disesuaikan dengan kesepakatan tim.

| Anggota | Tanggung jawab |
|---|---|
| Radit (`xradit`) | Setup PHPCS/PHPUnit, baseline, review akhir, integrasi branch & PR |
| Fathin (`EXCELL`) | Smell #1 (Duplicate Code) + unit test `BarangFormTest` |
| Fitriani (`bungafitrianii`) | Smell #2 (Long Method `barang.php`) + unit test `BarangQueryTest` |
| Nadya (`nadyAAA`) | Smell #3 (Magic Number) dan #4 (Rename) + verifikasi test |
| Zakiyyah (`zakiyyah-prog`) | Smell #5 (repository & guard clauses), PSR-12, dokumentasi |

Setiap anggota menjalankan `phpunit` dan `phpcs` sebelum push, lalu commit-nya direview oleh minimal satu anggota lain.

---

## B. Progress

### B.1 Refactoring yang sudah selesai

| Commit | Ringkasan |
|---|---|
| [`3c0bdde`](https://github.com/xradit/sistem-kasir-pos-by-bismillah-amiin-teams/commit/3c0bdde) | Harness PHPUnit, konfigurasi PHPCS, `.gitignore` tooling |
| [`3e31143`](https://github.com/xradit/sistem-kasir-pos-by-bismillah-amiin-teams/commit/3e31143) | Ekstraksi logika form bersama tambah/edit |
| [`749ef78`](https://github.com/xradit/sistem-kasir-pos-by-bismillah-amiin-teams/commit/749ef78) | Ekstraksi query katalog, statistik, dan pesan |
| [`4319bb3`](https://github.com/xradit/sistem-kasir-pos-by-bismillah-amiin-teams/commit/4319bb3) | Konstanta ambang stok kritis |
| [`90b0687`](https://github.com/xradit/sistem-kasir-pos-by-bismillah-amiin-teams/commit/90b0687) | Rename variabel ambigu |
| [`7eb08fd`](https://github.com/xradit/sistem-kasir-pos-by-bismillah-amiin-teams/commit/7eb08fd) | Pindahkan persistensi & pemetaan error dari halaman |
| [`aede571`](https://github.com/xradit/sistem-kasir-pos-by-bismillah-amiin-teams/commit/aede571) | PSR-12 + line ending LF untuk file PHP |
| [`a4ef806`](https://github.com/xradit/sistem-kasir-pos-by-bismillah-amiin-teams/commit/a4ef806) | Pecah fungsi repository menjadi helper terfokus |

### B.2 Hasil ukur ulang vs baseline

Cakupan sama: kode produksi, tanpa `vendor/` dan `tests/`.

| Metrik | Alat | Baseline | Sesudah | Perubahan |
|---|---|---|---|---|
| Error coding standard | PHPCS | 64 | **0** | −64 |
| Warning coding standard | PHPCS | 52 | **51** | −1 |
| Clone duplikasi | jscpd | 5 (86 baris, 6,21%) | **3 (55 baris, 3,43%)** | −2 clone, −31 baris |
| Fungsi terdeteksi | Lizard | 8 | **24** | +16 fungsi kecil |
| NLOC produksi | Lizard | 1.274 | 1.397 | +123 (wrapper hasil ekstraksi) |
| Rata-rata CCN | Lizard | 2,9 | **3,1** | +0,2 |
| Rata-rata panjang fungsi | Lizard | 9,1 | **13,0** | +3,9 |
| Fungsi terpanjang | Lizard | 21 | **26** (`barang_perbarui`) | +5 |
| Test | PHPUnit | 14 test / 20 assertion | **38 test / 71 assertion** | +24 test |
| Syntax | `php -l` | 0 gagal | **0 gagal** | tetap |

Interpretasi:

- **Coding standard:** seluruh error PSR-12 hilang; warning tersisa 45 baris >120 karakter (mayoritas markup HTML/SVG) dan 6 peringatan *side effects* pada file include prosedural seperti `config.php`.
- **Duplikasi:** turun dari 6,21% menjadi 3,43%. Sisa 3 clone adalah markup form statis tambah/edit yang masih bisa diekstrak menjadi partial view.
- **Kompleksitas:** jumlah fungsi naik karena logika diekstrak menjadi unit kecil. Rata-rata CCN tetap rendah (3,1), tidak ada fungsi yang melewati ambang CCN 15. NLOC total naik karena penambahan deklarasi fungsi dan validasi terpusat, bukan karena fitur baru.
- **Test:** bertambah dari 14 menjadi 38 test, semuanya hijau.

### B.3 Bukti test lolos sebelum dan sesudah

Sebelum refactoring (kode produksi belum diubah, commit harness `3c0bdde`):

```text
PHPUnit 9.6.39
OK (14 tests, 20 assertions)
```

Sesudah seluruh refactoring (commit `a4ef806`):

```text
PHPUnit 9.6.39
OK (38 tests, 71 assertions)
```

Selain itu `php -l` dijalankan pada seluruh file PHP: **0 syntax error** sebelum dan sesudah.

### B.4 Kendala

1. **PHP tidak ada di PATH**; harus memakai `C:\xampp\php\php.exe`.
2. **Composer belum terpasang** di repo sehingga tooling dipasang lewat `composer.phar`.
3. **Line ending campuran CRLF/LF** membuat PHPCS gagal pada aturan header; diselesaikan dengan `.gitattributes` (`*.php text eol=lf`).
4. **Tidak ada database/.env di worktree terpisah**, sehingga test yang berjalan baru unit test fungsi murni; jalur CRUD belum diuji end-to-end.
5. **Sisa 51 warning PSR-12** dan 3 clone markup belum nol.
6. Branch belum di-push karena membutuhkan kredensial akun GitHub tim.

### B.5 Rencana sisa sprint

1. Push branch dan buka Pull Request ke `main`.
2. Review tiap commit (minimal satu reviewer per commit).
3. Ekstrak sisa markup form yang duplikat menjadi partial view.
4. Tambah integration test CRUD memakai database uji dengan transaksi `ROLLBACK`.
5. Putuskan apakah warning baris panjang perlu dipecah atau dikecualikan secara terdokumentasi.
6. Merge setelah `phpunit` dan `phpcs` (0 error) hijau di branch.

---

## Lampiran: cara mereproduksi

```powershell
# 1. Install tooling
C:\xampp\php\php.exe composer.phar install

# 2. Coding standard
C:\xampp\php\php.exe vendor\bin\phpcs
C:\xampp\php\php.exe vendor\bin\phpcbf

# 3. Test
C:\xampp\php\php.exe vendor\phpunit\phpunit\phpunit

# 4. Kompleksitas
py -m lizard -l php .

# 5. Duplikasi
npx jscpd --pattern "**/*.php" --ignore "**/.git/**,**/vendor/**,**/tests/**" --min-lines 10 --min-tokens 70 .
```
