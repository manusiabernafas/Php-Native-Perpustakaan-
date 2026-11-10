<?php
$_s = setting();
$_telat = (int) q('SELECT COUNT(*) FROM peminjaman WHERE tgl_kembali IS NULL AND jatuh_tempo < CURDATE()')->fetchColumn();
$_menu = [
    'Layanan' => [['dashboard', 'Beranda', 'home', 0], ['sirkulasi', 'Pinjam & kembali', 'pindai', 0], ['pinjaman', 'Peminjaman', 'buku', $_telat],
                  ['denda', 'Denda', 'koin', 0], ['kunjungan', 'Buku tamu', 'pintu', 0]],
    'Koleksi' => [['buku', 'Buku', 'buku2', 0], ['anggota', 'Anggota', 'users', 0], ['laporan', 'Laporan', 'grafik', 0]],
    'Akun' => array_merge(is_admin() ? [['pengaturan', 'Pengaturan', 'setel', 0]] : [], [['profil', 'Profil & sandi', 'user', 0]]),
];
$_cur = explode('.', $_GET['page'] ?? 'dashboard')[0];
$_flash = flash();
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<meta name="robots" content="noindex">
<title><?= e($title ?? 'Beranda') ?> · <?= e($_s['nama_perpus']) ?></title>
<link rel="icon" href="assets/favicon.svg" type="image/svg+xml">
<link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
<div class="app">
  <aside class="samping no-print" id="samping">
    <a class="merek" href="<?= url('dashboard') ?>"><span class="logo"><?= icon('buku2', 22) ?></span><span><b><?= e($_s['nama_perpus']) ?></b><small><?= e($_s['nama_sekolah']) ?></small></span></a>
    <a class="btn kuning blok" href="<?= url('sirkulasi') ?>" style="margin:6px 0 10px"><?= icon('pindai', 18) ?> Layani peminjaman</a>
    <?php foreach ($_menu as $_g => $_items): ?>
      <div class="nav-judul"><?= e($_g) ?></div>
      <nav class="nav">
        <?php foreach ($_items as [$_k, $_l, $_i, $_n]): ?>
          <a href="<?= url($_k) ?>" class="<?= $_cur === $_k ? 'aktif' : '' ?>"><?= icon($_i, 19) ?> <?= e($_l) ?><?php if ($_n): ?><span class="n" title="Terlambat"><?= $_n ?></span><?php endif; ?></a>
        <?php endforeach; ?>
      </nav>
    <?php endforeach; ?>
    <div class="grow"></div>
    <a class="lihat-katalog" href="<?= url('katalog') ?>" target="_blank"><?= icon('mata', 17) ?> Lihat katalog online</a>
    <div class="saya">
      <span class="av"><?= e(mb_strtoupper(mb_substr(user()['nama'], 0, 1))) ?></span>
      <span class="grow" style="min-width:0"><b><?= e(explode(',', user()['nama'])[0]) ?></b><small><?= e(LABEL_ROLE[role()] ?? role()) ?></small></span>
      <a class="ibtn" href="<?= url('logout') ?>" title="Keluar" aria-label="Keluar"><?= icon('keluar', 19) ?></a>
    </div>
  </aside>
  <main class="utama">
    <div class="atas-hp no-print"><button class="ibtn" type="button" id="buka-menu" aria-label="Buka menu"><?= icon('menu') ?></button><b><?= e($_s['nama_perpus']) ?></b></div>
    <div class="judul-hal">
      <div>
        <?php if (!empty($kembali)): ?><a class="kembali no-print" href="<?= e($kembali[0]) ?>"><?= icon('kiri', 15) ?> <?= e($kembali[1]) ?></a><?php endif; ?>
        <h1><?= e($title ?? 'Beranda') ?></h1>
        <?php if (!empty($sub)): ?><p><?= $sub ?></p><?php endif; ?>
      </div>
      <?php if (!empty($actions)): ?><div class="aksi no-print"><?= $actions ?></div><?php endif; ?>
    </div>
    <?php if ($_flash): ?><div class="pesan <?= e($_flash['type']) ?>"><?= icon($_flash['type'] === 'error' ? 'awas' : ($_flash['type'] === 'info' ? 'info' : 'centang')) ?> <span><?= e($_flash['msg']) ?></span></div><?php endif; ?>
