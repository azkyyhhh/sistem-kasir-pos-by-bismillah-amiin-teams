# Backend Amanah Store (PHP + Supabase PostgreSQL)

Backend sistem kasir Amanah Store menggunakan PHP Native + PDO yang terhubung langsung ke cloud database **Supabase (PostgreSQL)**.

## Isi Berkas
| File / Modul | Fungsi |
|---|---|
| `config.php` | Setelan koneksi Supabase via PDO pgsql, manajemen sesi, dan proteksi CSRF |
| `auth.php` | Helper autentikasi `require_login()` dan `require_role()` |
| `login.php` | Halaman autentikasi akun Owner & Kasir |
| `logout.php` | Proses keluar dari sistem kasir (POST + CSRF) |
| `tambah_kasir.php` | Pendaftaran akun kasir baru (khusus Owner) |
| `hapus_barang.php` | Handler penghapusan barang (POST + CSRF) |

## Cara Menjalankan
1. Pastikan ekstensi `pdo_pgsql` aktif di `php.ini`.
2. Salin `.env.example` menjadi `.env` lalu masukkan kredensial Supabase Anda.
3. Jalankan web server lokal:
   ```bash
   php -S localhost:8000
   ```
4. Buka `http://localhost:8000/login.php` pada browser atau Postman.
