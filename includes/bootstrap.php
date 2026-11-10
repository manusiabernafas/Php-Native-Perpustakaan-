<?php
session_start();
date_default_timezone_set('Asia/Jakarta');

function db(): PDO
{
    static $pdo = null;
    if ($pdo === null) {
        $c = require __DIR__ . '/../config/database.php';
        $dsn = "mysql:host={$c['host']};port={$c['port']};dbname={$c['database']};charset=utf8mb4";
        try {
            $pdo = new PDO($dsn, $c['username'], $c['password'], [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            ]);
        } catch (PDOException $e) {
            die('<h3>Koneksi database gagal.</h3><p>Cek <b>config/database.php</b> dan pastikan database <b>'
                . htmlspecialchars($c['database']) . '</b> sudah di-import dari folder <b>database/</b>.</p>');
        }
    }
    return $pdo;
}

function q(string $sql, array $params = []): PDOStatement
{
    $st = db()->prepare($sql);
    $st->execute($params);
    return $st;
}

function e($v): string
{
    return htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
}

const BULAN_ID = ['', 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];

function tgl($date, bool $panjang = true): string
{
    if (!$date) return '-';
    $t = strtotime($date);
    $b = BULAN_ID[(int) date('n', $t)];
    return date('j', $t) . ' ' . ($panjang ? $b : substr($b, 0, 3)) . ' ' . date('Y', $t);
}

function url(string $page = 'dashboard', array $params = []): string
{
    return 'index.php?' . http_build_query(['page' => $page] + $params);
}

function redirect(string $page, array $params = []): void
{
    header('Location: ' . url($page, $params));
    exit;
}

function flash(?string $msg = null, string $type = 'ok')
{
    if ($msg !== null) {
        $_SESSION['flash'] = ['msg' => $msg, 'type' => $type];
        return null;
    }
    $f = $_SESSION['flash'] ?? null;
    unset($_SESSION['flash']);
    return $f;
}

// ---------------------------------------------------------------- akun & peran

function user(): ?array
{
    return $_SESSION['user'] ?? null;
}

function require_login(): void
{
    if (!user()) {
        flash('Silakan masuk terlebih dahulu.', 'error');
        redirect('login');
    }
    // Baca ulang dari database: perubahan peran / penonaktifan langsung berlaku
    $u = q('SELECT id, nama, username, role, aktif FROM pengguna WHERE id = ?', [user()['id']])->fetch();
    if (!$u || !$u['aktif']) {
        $_SESSION = [];
        flash('Akun Anda tidak aktif. Hubungi kepala perpustakaan.', 'error');
        redirect('login');
    }
    $_SESSION['user'] = ['id' => (int) $u['id'], 'nama' => $u['nama'], 'username' => $u['username'], 'role' => $u['role']];
}

function role(): string
{
    return user()['role'] ?? '';
}

function is_admin(): bool
{
    return role() === 'admin';
}

function require_role(string ...$roles): void
{
    if (!in_array(role(), $roles, true)) {
        flash('Menu itu tidak tersedia untuk akun Anda.', 'error');
        redirect('dashboard');
    }
}

const LABEL_ROLE = ['admin' => 'Kepala Perpustakaan', 'petugas' => 'Petugas'];

// ---------------------------------------------------------------- keamanan

function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(16));
    return $_SESSION['csrf'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="_csrf" value="' . csrf_token() . '">';
}

function verify_csrf(): void
{
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && !hash_equals(csrf_token(), (string) ($_POST['_csrf'] ?? ''))) {
        http_response_code(403);
        die('Sesi formulir kedaluwarsa. Muat ulang halaman lalu coba lagi.');
    }
}

/** Batas percobaan sederhana berbasis sesi + IP (login & cek rapor). */
function batas_coba(string $kunci, int $maks = 5, int $detik = 600): bool
{
    $now = time();
    $d = $_SESSION['coba'][$kunci] ?? ['n' => 0, 't' => $now];
    if ($now - $d['t'] > $detik) $d = ['n' => 0, 't' => $now];
    if ($d['n'] >= $maks) {
        $_SESSION['coba'][$kunci] = $d;
        return false;
    }
    $d['n']++;
    $_SESSION['coba'][$kunci] = $d;
    return true;
}

function reset_coba(string $kunci): void
{
    unset($_SESSION['coba'][$kunci]);
}

// ---------------------------------------------------------------- data perpustakaan

function setting(): array
{
    static $s = null;
    return $s ??= q('SELECT * FROM pengaturan WHERE id = 1')->fetch() ?: [];
}

function rupiah($n): string
{
    return 'Rp' . number_format((int) $n, 0, ',', '.');
}

/** Aturan pinjam sesuai jenis anggota: [maks buku, lama hari]. */
function aturan(string $jenis): array
{
    $s = setting();
    return $jenis === 'guru' ? [(int) $s['maks_guru'], (int) $s['lama_guru']] : [(int) $s['maks_siswa'], (int) $s['lama_siswa']];
}

/** Jumlah hari terlambat (0 bila belum lewat jatuh tempo). */
function hari_telat(string $jatuhTempo, ?string $tanggal = null): int
{
    $a = new DateTime(substr($jatuhTempo, 0, 10));
    $b = new DateTime(substr($tanggal ?? date('Y-m-d'), 0, 10));
    return $b > $a ? (int) $a->diff($b)->days : 0;
}

function denda_hitung(string $jatuhTempo, ?string $tanggal = null): int
{
    return hari_telat($jatuhTempo, $tanggal) * (int) setting()['denda_per_hari'];
}

/** Denda belum lunas milik anggota: pinjaman yang sudah kembali + perkiraan denda pinjaman yang sedang terlambat. */
function denda_anggota(int $anggotaId): array
{
    $tercatat = (int) q('SELECT COALESCE(SUM(denda), 0) FROM peminjaman WHERE anggota_id = ? AND tgl_kembali IS NOT NULL AND denda_lunas = 0', [$anggotaId])->fetchColumn();
    $berjalan = 0;
    foreach (q('SELECT jatuh_tempo FROM peminjaman WHERE anggota_id = ? AND tgl_kembali IS NULL AND jatuh_tempo < CURDATE()', [$anggotaId])->fetchAll() as $p) {
        $berjalan += denda_hitung($p['jatuh_tempo']);
    }
    return ['tercatat' => $tercatat, 'berjalan' => $berjalan];
}

const STATUS_EKS = ['tersedia' => ['Tersedia', 'hijau'], 'dipinjam' => ['Dipinjam', 'kuning'], 'rusak' => ['Rusak', 'abu'], 'hilang' => ['Hilang', 'merah']];

function chip(array $map, string $k): string
{
    [$l, $w] = $map[$k] ?? [ucfirst($k), 'abu'];
    return '<span class="chip ' . $w . '">' . e($l) . '</span>';
}

/** Sampul buku: gambar unggahan bila ada, bila tidak sampul berwarna otomatis berisi judul & pengarang. */
function sampul(array $b, string $ukuran = ''): string
{
    if (!empty($b['sampul']) && preg_match('/^[a-z0-9-]+\.(jpg|png|webp)$/', $b['sampul'])) {
        return '<div class="sampul ' . $ukuran . ' foto"><img src="uploads/sampul/' . e($b['sampul']) . '" alt="Sampul ' . e($b['judul']) . '" loading="lazy"></div>';
    }
    $warna = ['biru', 'kuning', 'ungu', 'hijau', 'merah', 'teal', 'oranye', 'pink', 'coklat'];
    // Warna diambil dari judul (bukan kategori) agar rak katalog tetap warna-warni
    $w = $warna[crc32($b['judul']) % count($warna)];
    $pola = crc32($b['pengarang'] ?? '') % 3;
    return '<div class="sampul ' . $ukuran . ' w-' . e($w) . ' pola' . $pola . '" aria-hidden="true"><b>' . e(mb_strimwidth($b['judul'], 0, 60, '…')) . '</b><small>' . e($b['pengarang'] ?? '') . '</small></div>';
}

/** Barcode Code 39 sebagai SVG (bisa dipindai scanner barcode biasa). */
function barcode39(string $teks, int $tinggi = 46): string
{
    static $pola = [
        '0' => 'nnnwwnwnn', '1' => 'wnnwnnnnw', '2' => 'nnwwnnnnw', '3' => 'wnwwnnnnn', '4' => 'nnnwwnnnw', '5' => 'wnnwwnnnn', '6' => 'nnwwwnnnn',
        '7' => 'nnnwnnwnw', '8' => 'wnnwnnwnn', '9' => 'nnwwnnwnn', 'A' => 'wnnnnwnnw', 'B' => 'nnwnnwnnw', 'C' => 'wnwnnwnnn', 'D' => 'nnnnwwnnw',
        'E' => 'wnnnwwnnn', 'F' => 'nnwnwwnnn', 'G' => 'nnnnnwwnw', 'H' => 'wnnnnwwnn', 'I' => 'nnwnnwwnn', 'J' => 'nnnnwwwnn', 'K' => 'wnnnnnnww',
        'L' => 'nnwnnnnww', 'M' => 'wnwnnnnwn', 'N' => 'nnnnwnnww', 'O' => 'wnnnwnnwn', 'P' => 'nnwnwnnwn', 'Q' => 'nnnnnnwww', 'R' => 'wnnnnnwwn',
        'S' => 'nnwnnnwwn', 'T' => 'nnnnwnwwn', 'U' => 'wwnnnnnnw', 'V' => 'nwwnnnnnw', 'W' => 'wwwnnnnnn', 'X' => 'nwnnwnnnw', 'Y' => 'wwnnwnnnn',
        'Z' => 'nwwnwnnnn', '-' => 'nwnnnnwnw', '.' => 'wwnnnnwnn', ' ' => 'nwwnnnwnn', '*' => 'nwnnwnwnn',
    ];
    $teks = strtoupper(preg_replace('/[^0-9A-Za-z\-. ]/', '', $teks));
    $x = 0;
    $rect = '';
    foreach (str_split('*' . $teks . '*') as $c) {
        foreach (str_split($pola[$c]) as $i => $p) {
            $lebar = $p === 'w' ? 3 : 1;
            if ($i % 2 === 0) $rect .= '<rect x="' . $x . '" y="0" width="' . $lebar . '" height="' . $tinggi . '"/>';
            $x += $lebar;
        }
        $x += 1; // jeda antar karakter
    }
    return '<svg class="barcode" viewBox="0 0 ' . $x . ' ' . $tinggi . '" width="' . ($x * 1.4) . '" height="' . $tinggi . '" preserveAspectRatio="none" role="img" aria-label="Barcode ' . e($teks) . '"><g fill="#000">' . $rect . '</g></svg>';
}

/** Baca CSV unggahan (pemisah ; atau , dideteksi otomatis, BOM dibuang). */
function baca_csv(string $path, int $maksBaris = 2000): array
{
    $isi = file_get_contents($path, false, null, 0, 2_000_000);
    if ($isi === false) return [];
    $isi = preg_replace('/^\xEF\xBB\xBF/', '', $isi);
    $baris1 = strtok($isi, "\n");
    $pisah = substr_count((string) $baris1, ';') >= substr_count((string) $baris1, ',') ? ';' : ',';
    $out = [];
    $fh = fopen('php://temp', 'r+');
    fwrite($fh, $isi);
    rewind($fh);
    while (($r = fgetcsv($fh, 0, $pisah, '"', '')) !== false && count($out) < $maksBaris) {
        if ($r === [null] || (count($r) === 1 && trim((string) $r[0]) === '')) continue;
        $out[] = array_map(fn($x) => trim((string) $x), $r);
    }
    fclose($fh);
    return $out;
}

function kirim_csv(string $nama, array $baris): void
{
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="' . preg_replace('/[^A-Za-z0-9._-]/', '_', $nama) . '"');
    $o = fopen('php://output', 'w');
    fwrite($o, "\xEF\xBB\xBF");
    foreach ($baris as $r) {
        // Sel diawali = + - @ diberi kutip satu agar tidak dijalankan Excel sebagai rumus
        fputcsv($o, array_map(fn($v) => is_string($v) && preg_match('/^[=+\-@\t\r]/', $v) ? "'" . $v : $v, $r), ';', '"', '');
    }
    fclose($o);
    exit;
}

// ---------------------------------------------------------------- ikon

function icon(string $name, int $size = 18): string
{
    // Ikon garis gaya Lucide, disematkan agar tetap jalan tanpa internet
    static $p = [
        'home' => '<path d="m3 9 9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/><path d="M9 22V12h6v10"/>',
        'users' => '<path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/>',
        'user' => '<path d="M19 21v-2a4 4 0 0 0-4-4H9a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/>',
        'pena' => '<path d="M12 20h9"/><path d="M16.5 3.5a2.12 2.12 0 0 1 3 3L7 19l-4 1 1-4Z"/>',
        'grid' => '<rect width="18" height="18" x="3" y="3" rx="2"/><path d="M3 9h18M3 15h18M9 3v18M15 3v18"/>',
        'buku' => '<path d="M4 19.5v-15A2.5 2.5 0 0 1 6.5 2H19a1 1 0 0 1 1 1v18a1 1 0 0 1-1 1H6.5a1 1 0 0 1 0-5H20"/>',
        'kelas' => '<path d="M2 20h20M5 20V9l7-5 7 5v11"/><path d="M10 20v-5h4v5"/>',
        'cetak' => '<path d="M6 9V2h12v7M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"/><rect width="12" height="8" x="6" y="14"/>',
        'unduh' => '<path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4M7 10l5 5 5-5M12 15V3"/>',
        'unggah' => '<path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4M17 8l-5-5-5 5M12 3v12"/>',
        'setel' => '<circle cx="12" cy="12" r="3"/><path d="M12 2v3M12 19v3M4.2 4.2l2.1 2.1M17.7 17.7l2.1 2.1M2 12h3M19 12h3M4.2 19.8l2.1-2.1M17.7 6.3l2.1-2.1"/>',
        'keluar' => '<path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><path d="m16 17 5-5-5-5M21 12H9"/>',
        'plus' => '<path d="M5 12h14M12 5v14"/>',
        'centang' => '<path d="M20 6 9 17l-5-5"/>',
        'silang' => '<path d="M18 6 6 18M6 6l12 12"/>',
        'cari' => '<circle cx="11" cy="11" r="8"/><path d="m21 21-4.3-4.3"/>',
        'kunci' => '<rect width="18" height="11" x="3" y="11" rx="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/>',
        'buka' => '<rect width="18" height="11" x="3" y="11" rx="2"/><path d="M7 11V7a5 5 0 0 1 9.9-1"/>',
        'kiri' => '<path d="m12 19-7-7 7-7M19 12H5"/>',
        'kanan' => '<path d="M5 12h14M12 5l7 7-7 7"/>',
        'grafik' => '<path d="M3 3v18h18"/><path d="M18 17V9M13 17V5M8 17v-3"/>',
        'kalender' => '<rect width="18" height="18" x="3" y="4" rx="2"/><path d="M16 2v4M8 2v4M3 10h18"/>',
        'jam' => '<circle cx="12" cy="12" r="10"/><path d="M12 6v6l4 2"/>',
        'kirim' => '<path d="m22 2-7 20-4-9-9-4Z"/><path d="M22 2 11 13"/>',
        'bintang' => '<path d="M12 2l3.09 6.26L22 9.27l-5 4.87 1.18 6.88L12 17.77l-6.18 3.25L7 14.14 2 9.27l6.91-1.01z"/>',
        'info' => '<circle cx="12" cy="12" r="10"/><path d="M12 16v-4M12 8h.01"/>',
        'awas' => '<path d="m21.73 18-8-14a2 2 0 0 0-3.48 0l-8 14A2 2 0 0 0 4 21h16a2 2 0 0 0 1.73-3"/><path d="M12 9v4M12 17h.01"/>',
        'menu' => '<path d="M4 6h16M4 12h16M4 18h16"/>',
        'sampah' => '<path d="M3 6h18"/><path d="M19 6v14c0 1-1 2-2 2H7c-1 0-2-1-2-2V6"/><path d="M8 6V4c0-1 1-2 2-2h4c1 0 2 1 2 2v2"/>',
        'mata' => '<path d="M2 12s3-7 10-7 10 7 10 7-3 7-10 7-10-7-10-7Z"/><circle cx="12" cy="12" r="3"/>',
        'buku2' => '<path d="M2 3h6a4 4 0 0 1 4 4v14a3 3 0 0 0-3-3H2z"/><path d="M22 3h-6a4 4 0 0 0-4 4v14a3 3 0 0 1 3-3h7z"/>',
        'pindai' => '<path d="M3 7V5a2 2 0 0 1 2-2h2M17 3h2a2 2 0 0 1 2 2v2M21 17v2a2 2 0 0 1-2 2h-2M7 21H5a2 2 0 0 1-2-2v-2"/><path d="M7 8v8M11 8v8M14 8v8M17 8v8"/>',
        'pinjam' => '<path d="M9 14 4 9l5-5"/><path d="M4 9h10.5a5.5 5.5 0 0 1 0 11H11"/>',
        'kembali2' => '<path d="m15 14 5-5-5-5"/><path d="M20 9H9.5a5.5 5.5 0 0 0 0 11H13"/>',
        'kartu' => '<rect width="20" height="14" x="2" y="5" rx="2"/><circle cx="8" cy="12" r="2"/><path d="M14 10h4M14 14h4"/>',
        'koin' => '<circle cx="12" cy="12" r="9"/><path d="M14.5 9.5c-.5-1-1.5-1.5-2.5-1.5-1.4 0-2.5.9-2.5 2s1.1 1.7 2.5 2 2.5.9 2.5 2-1.1 2-2.5 2c-1 0-2-.5-2.5-1.5M12 6.5v1.5M12 16v1.5"/>',
        'pintu' => '<path d="M13 4h3a2 2 0 0 1 2 2v14"/><path d="M2 20h3M13 20h9"/><path d="M10 12v.01"/><path d="M13 4.56v16.88a.5.5 0 0 1-.6.49l-6-1.2a.5.5 0 0 1-.4-.49V5.76a.5.5 0 0 1 .4-.49l6-1.2a.5.5 0 0 1 .6.49Z"/>',
        'label' => '<path d="M12.6 2.6a2 2 0 0 0-1.4-.6H4a2 2 0 0 0-2 2v7.2a2 2 0 0 0 .6 1.4l8.7 8.7a2.4 2.4 0 0 0 3.4 0l6.6-6.6a2.4 2.4 0 0 0 0-3.4z"/><circle cx="7.5" cy="7.5" r=".5" fill="currentColor"/>',
        'salin' => '<rect width="14" height="14" x="8" y="8" rx="2"/><path d="M4 16c-1.1 0-2-.9-2-2V4c0-1.1.9-2 2-2h10c1.1 0 2 .9 2 2"/>',
    ];
    return '<svg class="ic" width="' . $size . '" height="' . $size . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . ($p[$name] ?? $p['info']) . '</svg>';
}
