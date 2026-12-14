# Amanah Store — Sistem Kasir (POS) & Manajemen Stok Toko Kelontong

Aplikasi web Sistem Kasir (Point of Sale) dan manajemen stok toko kelontong untuk **Amanah Store**, dibangun menggunakan **PHP Native (PDO)** yang terhubung ke **Supabase (PostgreSQL)** serta dilengkapi antarmuka responsif untuk perangkat mobile, tablet/mesin POS, hingga desktop.

---

## Pembaruan Terbaru Proyek

Dokumen ini diperbarui untuk mencerminkan perkembangan proyek dari prototipe halaman login awal hingga integrasi backend PHP, database Supabase PostgreSQL, fitur CRUD data barang, dan penambahan prototipe UI halaman operasional baru:

1. **Integrasi Autentikasi, Sesi, & Hak Akses (Role-Based Access Control)**
   - Halaman login terintegrasi backend pada `login.php` (dengan redirect otomatis dari `index.html` dan `index.php`).
   - Keamanan sesi menggunakan cookie `httponly`, `samesite=Lax`, `session_regenerate_id(true)`, proteksi **CSRF token** (`csrf_token()`, `csrf_check()`), escaping HTML anti-XSS (`e()`), verifikasi hash kata sandi (`password_verify()`, `password_needs_rehash()`), serta mitigasi timing attack (`HASH_PALSU`).
   - Pembatasan akses peran `owner` dan `kasir` melalui `backend/auth.php` (`require_login()`, `require_role()`), logout aman via `POST` (`backend/logout.php`), serta pendaftaran akun kasir oleh owner (`backend/tambah_kasir.php`).

2. **Migrasi Database ke Supabase (PostgreSQL) & Konfigurasi `.env`**
   - `config.php` mendukung pembacaan konfigurasi dari file `.env` (berdasarkan `.env.example`) untuk koneksi **Supabase PostgreSQL** (`pgsql` + `sslmode=require`) maupun MySQL.
   - Penambahan `supabase_schema.sql` sebagai referensi skema awal PostgreSQL (`users`, `barang`, trigger `updated_at`, dan data contoh).
   - File `.gitignore` diperbarui untuk mengamankan `.env` dan konfigurasi lokal (Postman, IDE, dsb.).

3. **Dashboard & Fitur CRUD Data Barang**
   - **`dashboard.php`**: Menampilkan sapaan pengguna, peran, statistik ringkas jumlah jenis barang & stok kritis (`stok <= 5`), serta menu navigasi sesuai hak akses (`owner` vs `kasir`).
   - **`barang.php`**: Katalog barang lengkap dengan pencarian kode/nama barang, filter kategori, ringkasan statistik (total item, total kuantitas fisik, estimasi nilai aset modal khusus owner, dan jumlah stok kritis), serta kolom harga beli/margin khusus owner.
   - **`tambah_barang.php` & `edit_barang.php`**: Form khusus `owner` dengan generator kode barang otomatis (`BRG-xxxx`), validasi CSRF, relasi kategori menggunakan `kategori_id` (tabel `kategori`) sekaligus sinkronisasi nama teks `kategori`, validasi satuan sesuai `SATUAN_OPTIONS` (`['pcs', 'kg', 'botol', 'dus']`), dukungan harga fleksibel (`step="any"`, tidak harus kelipatan 100) via `parse_money()`, serta pemetaan error PostgreSQL (`23505`, `23502`, `22P02`) dan peringatan apabila opsi satuan kosong.
   - **`backend/hapus_barang.php`**: Penghapusan data barang khusus `owner` melalui `POST` + validasi CSRF.

4. **Peningkatan Responsivitas Halaman PHP**
   - Lapisan responsif bersama `css/responsive.css` dipakai seluruh halaman operasional PHP dengan tiga breakpoint: ponsel kecil (≤380px), tablet/POS landscape (641–1023px), dan desktop (≥1024px).
   - Di desktop, bottom navigation berubah menjadi sidebar kiri, konten memakai grid dua kolom (dashboard, kasir, kasbon, laporan, pengaturan), katalog barang melebar otomatis, dan panel checkout/keranjang tetap terlihat (sticky). Tampilan ponsel tetap mobile-first dengan bottom navigation.

5. **Penambahan Prototipe UI Frontend Baru (`public/`, `css/`, `script/`)** *(Belum Terintegrasi Backend)*
   - Tersedia prototipe antarmuka statis bergaya mobile-first untuk **Dashboard** (`public/dashboard.html`, `public/index.html`), **Kasir POS** (`public/kasir.html`), **Katalog Barang** (`public/data-barang.html`), dan **Tambah Barang** (`public/tambah-barang.html`) beserta stylesheet di `css/` dan interaktivitas dasar di `script/`.

6. **Dokumentasi Pengujian (`TESTING.md`)**
   - Penambahan `TESTING.md` yang mencatat hasil verifikasi skema database live Supabase, uji CRUD dengan rollback (`PASS=14, FAIL=0`), uji render & validasi `POST` satuan (`PASS=2` dan `PASS=6`), serta daftar ketidaksesuaian yang masih tersisa.

---

## Struktur Berkas Proyek

```text
sistem-kasir-pos-by-bismillah-amiin-teams/
├── .env.example              # Templat konfigurasi database Supabase PostgreSQL
├── .gitignore                # Pengecualian .env, .vscode, postman, dll.
├── README.md                 # Dokumentasi utama proyek
├── TESTING.md                # Laporan hasil testing CRUD barang & kesesuaian skema
├── supabase_schema.sql       # Skema awal PostgreSQL (referensi tabel users & barang)
│
├── config.php                # Loader .env, koneksi PDO, CSRF, XSS helper, SATUAN_OPTIONS, parse_money()
├── index.php                 # Entry point PHP (memuat login.php)
├── index.html                # Redirect otomatis ke login.php + tampilan halaman login
├── login.php                 # Halaman login Owner & Kasir (PDO + CSRF + Session)
├── dashboard.php             # Dashboard utama setelah login
├── barang.php                # Halaman katalog, pencarian, filter, dan statistik stok barang
├── tambah_barang.php         # Form tambah barang baru (khusus Owner)
├── edit_barang.php           # Form ubah data barang (khusus Owner)
│
├── backend/
│   ├── README.md             # Panduan ringkas modul backend PHP
│   ├── auth.php              # Helper autentikasi (current_user, require_login, require_role)
│   ├── logout.php            # Handler keluar sistem (POST + CSRF)
│   ├── tambah_kasir.php      # Halaman tambah akun kasir baru (khusus Owner)
│   └── hapus_barang.php      # Handler hapus data barang (POST + CSRF, khusus Owner)
│
├── assets/
│   └── images/
│       ├── amanah-store-3d-nbg.png
│       └── logo.png
│
├── css/
│   ├── style.css             # Styling responsif halaman login (login.php / index.html)
│   ├── global.css            # Stylesheet master prototipe UI di public/
│   ├── pos-ui.css            # Komponen UI bersama halaman PHP operasional
│   ├── responsive.css        # Breakpoint tablet & desktop untuk halaman PHP
│   ├── dashboard.css         # Stylesheet prototipe dashboard
│   ├── data-barang.css       # Stylesheet prototipe katalog barang
│   ├── kasir.css             # Stylesheet prototipe kasir POS
│   └── tambah-barang.css     # Stylesheet prototipe tambah barang
│
├── script/
│   ├── script.js             # Controller halaman login (toggle password & loading submit)
│   ├── global.js             # Controller navigasi bawah, modal 'Lainnya', & toast prototipe
│   ├── dashboard.js          # Interaksi filter periode & chart prototipe dashboard
│   ├── data-barang.js        # Interaksi pencarian & filter prototipe katalog barang
│   ├── kasir.js              # Kalkulator keranjang, nominal, & kembalian prototipe kasir
│   └── tambah-barang.js      # Kalkulator margin & pilih satuan prototipe tambah barang
│
└── public/                   # Prototipe UI statis (belum terhubung ke PHP/Supabase)
    ├── index.html
    ├── dashboard.html
    ├── kasir.html
    ├── data-barang.html
    └── tambah-barang.html
```

---

## Fitur & Hak Akses Pengguna

| Fitur | Owner | Kasir | Berkas Terkait |
|---|:---:|:---:|---|
| Login & Logout (CSRF + Session) | Ya | Ya | `login.php`, `backend/logout.php` |
| Dashboard Ringkasan Stok | Ya | Ya | `dashboard.php` |
| Lihat Katalog, Cari, & Filter Barang | Ya | Ya | `barang.php` |
| Lihat Harga Beli, Margin, & Nilai Aset Modal | Ya | Tidak | `barang.php` |
| Tambah, Edit, & Hapus Data Barang | Ya | Tidak | `tambah_barang.php`, `edit_barang.php`, `backend/hapus_barang.php` |
| Tambah Akun Staf Kasir | Ya | Tidak | `backend/tambah_kasir.php` |

---

## Cara Menjalankan Secara Lokal

1. **Prasyarat**
   - PHP 8.x dengan ekstensi **`pdo_pgsql`** aktif di `php.ini` (untuk Supabase PostgreSQL).
   - Kredensial database Supabase PostgreSQL.
2. **Konfigurasi Environment**
   - Salin `.env.example` menjadi `.env` di root proyek, lalu isi `DB_PASS` (dan parameter lainnya bila berbeda):
     ```env
     DB_DRIVER=pgsql
     DB_HOST=aws-0-ap-northeast-1.pooler.supabase.com
     DB_PORT=5432
     DB_NAME=postgres
     DB_USER=postgres.afgitvqdnfjabsousirf
     DB_PASS=MASUKKAN_PASSWORD_DATABASE_SUPABASE_ANDA
     ```
   - > **Catatan:** Jika file `.env` tidak ada, `config.php` akan fallback ke `DB_DRIVER=mysql` (`127.0.0.1:3306`, database `amanah_store`).
3. **Jalankan Server Lokal**
   ```bash
   php -S localhost:8000
   ```
4. **Akses Aplikasi**
   - Buka `http://localhost:8000/login.php` (atau `http://localhost:8000/`).

---

## Status Kesehatan Proyek & Catatan Teknis

Berdasarkan pemeriksaan menyeluruh kode proyek dan hasil uji pada `TESTING.md`:

- **Alur Aplikasi PHP Utama (`login.php`, `dashboard.php`, `barang.php`, `tambah_barang.php`, `edit_barang.php`, `backend/*`)**
  - Logika autentikasi, proteksi peran, proteksi CSRF, sanitasi XSS, validasi kategori (`kategori_id`), validasi satuan (`SATUAN_OPTIONS`), dan parsing harga fleksibel (`parse_money()`) telah terimplementasi dan lulus uji CRUD rollback pada Supabase (`PASS=14, FAIL=0`; detail lengkap di `TESTING.md`).
- **Hal yang Perlu Diperhatikan / Masih Perlu Penyempurnaan**
  1. **`supabase_schema.sql` belum sinkron dengan database live**: Skema di repo belum menyertakan tabel `kategori`, kolom `barang.kategori_id`, serta tipe enum `satuan_barang` (`pcs`, `kg`, `botol`, `dus`), dan seed awal masih memakai nilai satuan/kategori lama (`sak`, `pouch`, `bks`, `renceng`, `Sembako`).
  2. **Penanganan error duplikat email di `backend/tambah_kasir.php`**: Pengecekan masih menggunakan kode MySQL `'23000'`, sedangkan PostgreSQL mengembalikan `'23505'`.
  3. **Penanganan error & kasus tepi DB**:
     - `SQLSTATE 23503` (pelanggaran foreign key) belum dipetakan khusus di `tambah_barang.php` dan `edit_barang.php`.
     - `login.php`, `barang.php`, dan `backend/hapus_barang.php` belum membungkus query DB utama dengan blok `try/catch`.
     - Pencarian di `barang.php` memakai `LIKE` (case-sensitive di PostgreSQL; disarankan `ILIKE`).
     - `parse_money('1.000')` memperlakukan pemisah tunggal sebagai desimal (`1.0`), bukan pemisah ribuan Indonesia (`1000`).
  4. **Prototipe Frontend `public/` Belum Terhubung ke Backend**:
     - Halaman di `public/` (`dashboard.html`, `kasir.html`, `data-barang.html`, `tambah-barang.html`) masih menggunakan data statis/dummy dan belum terhubung ke PHP/Supabase.
     - Beberapa tautan di navigasi/modal `public/*.html` (`kasbon.html`, `laporan.html`, `pengaturan.html`) dan gambar produk (`public/assets/images/products/*.jpg`) belum tersedia.
     - Beberapa selektor/handler JS di prototipe belum selaras dengan HTML (misalnya tombol metode pembayaran `.payment-method-btn` vs `.payment-method-card` di `script/kasir.js`, tombol `+ Tambah` di `kasir.html`, serta pencocokan teks pill kategori yang menyertakan angka jumlah di `script/data-barang.js`).
