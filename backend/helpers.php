<?php
// Helper tampilan, format angka, tanggal Indonesia, pengaturan toko, & upload aman.

date_default_timezone_set('Asia/Jakarta');

function rupiah($n, bool $withPrefix = true): string
{
    $val = (float)$n;
    $formatted = number_format($val, 0, ',', '.');
    return $withPrefix ? 'Rp ' . $formatted : $formatted;
}

function rupiah_singkat($n): string
{
    $val = (float)$n;
    if (abs($val) >= 1000000) {
        $juta = $val / 1000000;
        $str = rtrim(rtrim(number_format($juta, 2, '.', ''), '0'), '.');
        return $str . 'M';
    }
    if (abs($val) >= 1000) {
        $rb = $val / 1000;
        $str = rtrim(rtrim(number_format($rb, 1, '.', ''), '0'), '.');
        return $str . 'rb';
    }
    return number_format($val, 0, ',', '.');
}

function tanggal_indonesia(?int $ts = null): string
{
    $ts = $ts ?? time();
    $hari = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];
    $bulan = [
        1 => 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
        'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'
    ];
    return $hari[(int)date('w', $ts)] . ', ' . (int)date('j', $ts) . ' ' . $bulan[(int)date('n', $ts)] . ' ' . date('Y', $ts);
}

function sapaan_waktu(): string
{
    $jam = (int)date('G');
    if ($jam >= 4 && $jam < 11) return 'Selamat Pagi';
    if ($jam >= 11 && $jam < 15) return 'Selamat Siang';
    if ($jam >= 15 && $jam < 18) return 'Selamat Sore';
    return 'Selamat Malam';
}

function table_exists(string $table): bool
{
    static $cache = [];
    if (isset($cache[$table])) return $cache[$table];
    try {
        $stmt = db()->prepare(
            "SELECT 1 FROM information_schema.tables WHERE table_schema = 'public' AND table_name = ? LIMIT 1"
        );
        $stmt->execute([$table]);
        $cache[$table] = (bool)$stmt->fetchColumn();
    } catch (Throwable $e) {
        $cache[$table] = false;
    }
    return $cache[$table];
}

function get_pengaturan_toko(): array
{
    $default = [
        'id' => 1,
        'nama_toko' => 'Amanah Store',
        'slogan' => 'Belanja Berkah & Terpercaya',
        'no_wa' => '',
        'jam_buka' => '06:00:00',
        'jam_tutup' => '22:00:00',
        'alamat' => '',
        'logo' => '',
    ];
    try {
        $row = db()->query('SELECT * FROM pengaturan_toko ORDER BY id ASC LIMIT 1')->fetch();
        if ($row) {
            return array_merge($default, $row);
        }
    } catch (Throwable $e) {
        // fallback ke default
    }
    return $default;
}

function toko_sedang_buka(array $toko): bool
{
    $buka = substr((string)($toko['jam_buka'] ?? '06:00'), 0, 5);
    $tutup = substr((string)($toko['jam_tutup'] ?? '22:00'), 0, 5);
    $now = date('H:i');
    if ($buka <= $tutup) {
        return $now >= $buka && $now <= $tutup;
    }
    return $now >= $buka || $now <= $tutup;
}

function inisial_barang(string $nama): string
{
    $words = preg_split('/\s+/', trim($nama));
    $init = '';
    foreach (array_slice($words ?: [], 0, 2) as $w) {
        if ($w !== '') {
            $init .= strtoupper(mb_substr($w, 0, 1));
        }
    }
    return $init !== '' ? $init : 'BR';
}

function upload_gambar_aman(string $field, string $subdir = 'barang', ?string &$errMsg = null): ?string
{
    if (empty($_FILES[$field]) || ($_FILES[$field]['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
        return null;
    }
    $f = $_FILES[$field];
    if (($f['error'] ?? UPLOAD_ERR_OK) !== UPLOAD_ERR_OK) {
        $errMsg = 'Gagal mengunggah gambar.';
        return null;
    }
    if (($f['size'] ?? 0) > 2 * 1024 * 1024) {
        $errMsg = 'Ukuran gambar maksimal 2MB.';
        return null;
    }
    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime = $finfo->file($f['tmp_name']);
    $allowed = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
    if (!isset($allowed[$mime])) {
        $errMsg = 'Format gambar harus JPG, PNG, atau WEBP.';
        return null;
    }
    $dir = dirname(__DIR__) . '/uploads/' . $subdir;
    if (!is_dir($dir)) {
        mkdir($dir, 0755, true);
    }
    $filename = $subdir . '_' . bin2hex(random_bytes(8)) . '.' . $allowed[$mime];
    $dest = $dir . '/' . $filename;
    if (!move_uploaded_file($f['tmp_name'], $dest)) {
        $errMsg = 'Gagal menyimpan file gambar.';
        return null;
    }
    return 'uploads/' . $subdir . '/' . $filename;
}

function log_riwayat_stok(int $barangId, int $userId, string $jenis, float $qtyPerubahan, float $stokSebelum, float $stokSesudah, string $keterangan = ''): void
{
    if (!table_exists('riwayat_stok')) return;
    try {
        $stmt = db()->prepare(
            'INSERT INTO riwayat_stok (barang_id, user_id, jenis, qty_perubahan, stok_sebelum, stok_sesudah, keterangan)
             VALUES (?, ?, ?, ?, ?, ?, ?)'
        );
        $stmt->execute([$barangId, $userId, $jenis, $qtyPerubahan, $stokSebelum, $stokSesudah, $keterangan]);
    } catch (Throwable $e) {
        // Abaikan agar tidak menggagalkan transaksi utama jika tabel belum siap
    }
}