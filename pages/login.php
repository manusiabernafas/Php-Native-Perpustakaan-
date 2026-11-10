<?php
if (user()) redirect('dashboard');
$err = null;
$username = strtolower(trim($_POST['username'] ?? ''));
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $kunci = 'login_' . $username . '_' . ($_SERVER['REMOTE_ADDR'] ?? '');
    if (!batas_coba($kunci, 5, 600)) {
        $err = 'Terlalu banyak percobaan masuk. Coba lagi 10 menit lagi.';
    } else {
        $u = q('SELECT * FROM pengguna WHERE username = ?', [$username])->fetch();
        if (!$u || !password_verify((string) ($_POST['password'] ?? ''), $u['password'])) {
            $err = 'Username atau kata sandi salah.';
        } elseif (!$u['aktif']) {
            $err = 'Akun ini dinonaktifkan.';
        } else {
            reset_coba($kunci);
            session_regenerate_id(true);
            $_SESSION['user'] = ['id' => (int) $u['id'], 'nama' => $u['nama'], 'username' => $u['username'], 'role' => $u['role']];
            redirect('dashboard');
        }
    }
}
$s = setting();
$f = flash();
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Masuk · <?= e($s['nama_perpus']) ?></title>
<link rel="icon" href="assets/favicon.svg" type="image/svg+xml">
<link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
<div class="login-wrap">
  <div class="login-kiri">
    <div class="merek" style="color:#fff"><span class="logo" style="background:#fff;color:var(--biru)"><?= icon('buku2', 22) ?></span><span><b><?= e($s['nama_perpus']) ?></b><small style="color:#dfe3ff"><?= e($s['nama_sekolah']) ?></small></span></div>
    <div>
      <h2>Melayani peminjaman jadi secepat memindai barcode.</h2>
      <p style="color:#dfe3ff;max-width:420px">Pinjam, kembali, denda, buku tamu, dan laporan perpustakaan dalam satu aplikasi.</p>
    </div>
    <div style="display:flex;gap:8px;align-items:flex-end" aria-hidden="true">
      <?php foreach ([[120, '#ffd166'], [170, '#8a9bff'], [100, '#ffffff'], [150, '#ff9f43'], [190, '#23b37a'], [130, '#e85d9a']] as [$h, $c]): ?><span style="width:34px;height:<?= $h ?>px;background:<?= $c ?>;border-radius:5px 5px 0 0;display:block"></span><?php endforeach; ?>
    </div>
  </div>
  <div class="login-kanan">
    <form method="post">
      <?= csrf_field() ?>
      <h1 style="font-size:28px">Masuk petugas</h1>
      <p class="muted" style="margin:6px 0 22px">Gunakan akun yang diberikan kepala perpustakaan.</p>
      <?php if ($f): ?><div class="pesan <?= e($f['type']) ?>"><?= e($f['msg']) ?></div><?php endif; ?>
      <?php if ($err): ?><div class="pesan error"><?= icon('awas') ?> <span><?= e($err) ?></span></div><?php endif; ?>
      <label class="f"><span>Username</span><input name="username" value="<?= e($username) ?>" autocomplete="username" required autofocus></label>
      <label class="f"><span>Kata sandi</span><input name="password" type="password" autocomplete="current-password" required></label>
      <button class="btn blok besar">Masuk</button>
      <p class="tengah kecil muted" style="margin-top:18px"><a href="<?= url('katalog') ?>">Buka katalog online</a> · <a href="<?= url('cek') ?>">Cek pinjaman anggota</a></p>
    </form>
  </div>
</div>
</body>
</html>
