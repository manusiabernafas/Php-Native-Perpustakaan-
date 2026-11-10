<?php
require __DIR__ . '/includes/bootstrap.php';

// Halaman yang bisa dibuka tanpa login (katalog online untuk siswa & guru)
$publik = ['katalog', 'detail', 'cek', 'login'];

$routes = [
    'katalog'        => 'pages/katalog.php',
    'detail'         => 'pages/detail.php',
    'cek'            => 'pages/cek.php',
    'login'          => 'pages/login.php',
    'logout'         => 'pages/logout.php',
    'dashboard'      => 'pages/dashboard.php',
    'sirkulasi'      => 'pages/sirkulasi/index.php',
    'sirkulasi.aksi' => 'pages/sirkulasi/aksi.php',
    'pinjaman'       => 'pages/sirkulasi/pinjaman.php',
    'denda'          => 'pages/sirkulasi/denda.php',
    'buku'           => 'pages/buku/index.php',
    'buku.form'      => 'pages/buku/form.php',
    'buku.lihat'     => 'pages/buku/lihat.php',
    'buku.aksi'      => 'pages/buku/aksi.php',
    'buku.impor'     => 'pages/buku/impor.php',
    'buku.label'     => 'pages/buku/label.php',
    'anggota'        => 'pages/anggota/index.php',
    'anggota.form'   => 'pages/anggota/form.php',
    'anggota.lihat'  => 'pages/anggota/lihat.php',
    'anggota.aksi'   => 'pages/anggota/aksi.php',
    'anggota.impor'  => 'pages/anggota/impor.php',
    'anggota.kartu'  => 'pages/anggota/kartu.php',
    'kunjungan'      => 'pages/kunjungan.php',
    'laporan'        => 'pages/laporan.php',
    'pengaturan'     => 'pages/pengaturan.php',
    'profil'         => 'pages/profil.php',
];

$page = $_GET['page'] ?? 'katalog';
if (!isset($routes[$page])) {
    http_response_code(404);
    $page = 'katalog';
}
if (!in_array($page, $publik, true)) require_login();
verify_csrf();

require __DIR__ . '/' . $routes[$page];
