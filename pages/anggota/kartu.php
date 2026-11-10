<?php
$s = setting();
if (!empty($_GET['id'])) $data = q('SELECT * FROM anggota WHERE id = ?', [(int) $_GET['id']])->fetchAll();
elseif (!empty($_GET['kelas'])) $data = q('SELECT * FROM anggota WHERE kelas = ? AND aktif = 1 ORDER BY nama', [$_GET['kelas']])->fetchAll();
else $data = q('SELECT * FROM anggota WHERE aktif = 1 ORDER BY jenis, kelas, nama')->fetchAll();
?>
<!DOCTYPE html>
<html lang="id"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0"><title>Kartu anggota · <?= e($s['nama_perpus']) ?></title>
<link rel="stylesheet" href="assets/css/style.css"></head>
<body>
<div class="alat-cetak no-print"><a class="btn putih" href="<?= url('anggota') ?>"><?= icon('kiri', 16) ?> Kembali</a><button class="btn" onclick="print()"><?= icon('cetak', 16) ?> Cetak <?= count($data) ?> kartu</button><span class="kecil muted">Ukuran kartu ATM (85,6 × 54 mm) · aktifkan "Background graphics" saat mencetak</span></div>
<div class="lembar">
  <div class="kartu-grid">
    <?php foreach ($data as $a): ?>
      <div class="kartu-cetak">
        <div class="kp"><div><b><?= e($s['nama_perpus']) ?></b><br><small><?= e($s['nama_sekolah']) ?></small></div><small>KARTU ANGGOTA</small></div>
        <div class="kb">
          <div><div class="nm"><?= e($a['nama']) ?></div><div><?= $a['jenis'] === 'guru' ? 'Guru / Staf' : 'Siswa · Kelas ' . e($a['kelas']) ?></div></div>
          <div style="text-align:center"><?= barcode39($a['kode'], 40) ?><div class="mono" style="font-weight:600;letter-spacing:.1em"><?= e($a['kode']) ?></div></div>
        </div>
      </div>
    <?php endforeach; ?>
  </div>
</div>
</body></html>
