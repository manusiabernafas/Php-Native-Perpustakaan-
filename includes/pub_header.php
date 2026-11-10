<?php $_s = setting(); $_flash = flash(); ?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= e($title ?? 'Katalog') ?> · <?= e($_s['nama_perpus']) ?></title>
<meta name="description" content="Katalog online <?= e($_s['nama_perpus']) ?> <?= e($_s['nama_sekolah']) ?>: cari buku, cek ketersediaan, dan lihat pinjaman.">
<link rel="icon" href="assets/favicon.svg" type="image/svg+xml">
<link rel="stylesheet" href="assets/css/style.css">
</head>
<body class="pub">
<header class="pub-atas">
  <div class="wadah">
    <a class="merek" href="<?= url('katalog') ?>"><span class="logo"><?= icon('buku2', 22) ?></span><span><b><?= e($_s['nama_perpus']) ?></b><small><?= e($_s['nama_sekolah']) ?></small></span></a>
    <nav>
      <a href="<?= url('katalog') ?>" class="<?= ($_GET['page'] ?? 'katalog') === 'katalog' ? 'aktif' : '' ?>">Katalog</a>
      <a href="<?= url('cek') ?>" class="<?= ($_GET['page'] ?? '') === 'cek' ? 'aktif' : '' ?>">Pinjaman saya</a>
      <a class="btn putih kecil" href="<?= url(user() ? 'dashboard' : 'login') ?>"><?= icon('kunci', 15) ?> <?= user() ? 'Panel petugas' : 'Petugas' ?></a>
    </nav>
  </div>
</header>
<?php if ($_flash): ?><div class="wadah" style="margin-top:16px"><div class="pesan <?= e($_flash['type']) ?>"><?= e($_flash['msg']) ?></div></div><?php endif; ?>
