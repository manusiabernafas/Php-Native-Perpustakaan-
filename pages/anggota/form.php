<?php
$id = (int) ($_GET['id'] ?? 0);
$a = $id ? q('SELECT * FROM anggota WHERE id = ?', [$id])->fetch() : null;
if ($id && !$a) { flash('Anggota tidak ditemukan.', 'error'); redirect('anggota'); }
$a = $_SESSION['form_anggota'] ?? $a ?: ['nama' => '', 'jenis' => 'siswa', 'kelas' => '', 'jk' => 'L', 'tgl_lahir' => '', 'no_hp' => ''];
$err = $_SESSION['form_err'] ?? [];
unset($_SESSION['form_anggota'], $_SESSION['form_err']);
$G = fn($k) => isset($err[$k]) ? '<span class="galat">' . e($err[$k]) . '</span>' : '';
$kelasAda = q('SELECT DISTINCT kelas FROM anggota WHERE kelas <> "Guru" ORDER BY kelas')->fetchAll(PDO::FETCH_COLUMN);
$title = $id ? 'Ubah anggota' : 'Tambah anggota';
$kembali = [$id ? url('anggota.lihat', ['id' => $id]) : url('anggota'), 'Kembali'];
require __DIR__ . '/../../includes/header.php';
?>
<form method="post" action="<?= url('anggota.aksi') ?>" class="kartu" style="max-width:720px">
  <?= csrf_field() ?><input type="hidden" name="aksi" value="simpan"><input type="hidden" name="id" value="<?= $id ?>">
  <label class="f"><span>Nama lengkap</span><input name="nama" value="<?= e($a['nama']) ?>" required maxlength="100"><?= $G('nama') ?></label>
  <div class="grid g3">
    <label class="f"><span>Jenis</span><select name="jenis"><option value="siswa">Siswa</option><option value="guru" <?= $a['jenis'] === 'guru' ? 'selected' : '' ?>>Guru / staf</option></select></label>
    <label class="f"><span>Kelas</span><input name="kelas" value="<?= e($a['kelas']) ?>" list="daftar-kelas" maxlength="20" placeholder="mis. X-1"><datalist id="daftar-kelas"><?php foreach ($kelasAda as $k): ?><option value="<?= e($k) ?>"><?php endforeach; ?></datalist><?= $G('kelas') ?></label>
    <label class="f"><span>Jenis kelamin</span><select name="jk"><option value="L">Laki-laki</option><option value="P" <?= $a['jk'] === 'P' ? 'selected' : '' ?>>Perempuan</option></select></label>
  </div>
  <div class="grid g2">
    <label class="f"><span>Tanggal lahir</span><input type="date" name="tgl_lahir" value="<?= e($a['tgl_lahir']) ?>"><?= $G('tgl_lahir') ?><small>Wajib untuk siswa: dipakai saat cek pinjaman di katalog.</small></label>
    <label class="f"><span>No. HP / WhatsApp</span><input name="no_hp" value="<?= e($a['no_hp']) ?>" inputmode="tel" placeholder="0812..."><?= $G('no_hp') ?><small>Untuk pengingat keterlambatan.</small></label>
  </div>
  <button class="btn"><?= icon('centang', 16) ?> Simpan</button>
  <?php if (!$id): ?><span class="kecil muted" style="margin-left:10px">Nomor anggota dibuat otomatis.</span><?php endif; ?>
</form>
<?php require __DIR__ . '/../../includes/footer.php'; ?>
