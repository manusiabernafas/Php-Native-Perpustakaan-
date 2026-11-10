<?php
$cari = trim($_GET['q'] ?? '');
$kelas = $_GET['kelas'] ?? '';
$status = ($_GET['status'] ?? '') === 'nonaktif' ? 0 : 1;
$daftarKelas = q('SELECT kelas, COUNT(*) n FROM anggota WHERE aktif = 1 GROUP BY kelas ORDER BY kelas = "Guru", kelas')->fetchAll();
$w = ['a.aktif = ?'];
$p = [$status];
if ($kelas !== '') { $w[] = 'a.kelas = ?'; $p[] = $kelas; }
if ($cari !== '') { $w[] = '(a.nama LIKE ? OR a.kode LIKE ?)'; array_push($p, "%$cari%", "%$cari%"); }
$data = q('SELECT a.*, (SELECT COUNT(*) FROM peminjaman p WHERE p.anggota_id = a.id AND p.tgl_kembali IS NULL) pinjam,
             (SELECT COUNT(*) FROM peminjaman p WHERE p.anggota_id = a.id AND p.tgl_kembali IS NULL AND p.jatuh_tempo < CURDATE()) telat,
             (SELECT COALESCE(SUM(denda),0) FROM peminjaman p WHERE p.anggota_id = a.id AND p.tgl_kembali IS NOT NULL AND p.denda_lunas = 0) denda,
             (SELECT COUNT(*) FROM peminjaman p WHERE p.anggota_id = a.id) total
           FROM anggota a WHERE ' . implode(' AND ', $w) . ' ORDER BY a.jenis, a.kelas, a.nama LIMIT 1000', $p)->fetchAll();
$title = 'Anggota';
$sub = count($data) . ' anggota ' . ($status ? 'aktif' : 'nonaktif');
$actions = '<a class="btn putih" target="_blank" href="' . url('anggota.kartu', $kelas !== '' ? ['kelas' => $kelas] : []) . '">' . icon('kartu', 16) . ' Cetak kartu' . ($kelas !== '' ? ' ' . e($kelas) : '') . '</a>'
    . '<a class="btn putih" href="' . url('anggota.impor') . '">' . icon('unggah', 16) . ' Impor CSV</a><a class="btn" href="' . url('anggota.form') . '">' . icon('plus', 16) . ' Tambah anggota</a>';
require __DIR__ . '/../../includes/header.php';
?>
<div class="kat-pil" style="margin-bottom:16px">
  <a href="<?= url('anggota', $cari ? ['q' => $cari] : []) ?>" class="<?= $kelas === '' ? 'aktif' : '' ?>">Semua</a>
  <?php foreach ($daftarKelas as $k): ?><a href="<?= url('anggota', ['kelas' => $k['kelas']]) ?>" class="<?= $kelas === $k['kelas'] ? 'aktif' : '' ?>"><?= e($k['kelas']) ?> · <?= (int) $k['n'] ?></a><?php endforeach; ?>
</div>
<div class="kartu rata">
  <form class="kartu-kepala filter" data-auto>
    <input type="hidden" name="page" value="anggota"><?php if ($kelas !== ''): ?><input type="hidden" name="kelas" value="<?= e($kelas) ?>"><?php endif; ?>
    <input class="input" name="q" value="<?= e($cari) ?>" placeholder="Cari nama atau nomor anggota" style="min-width:240px">
    <select class="input" name="status"><option value="aktif">Aktif</option><option value="nonaktif" <?= !$status ? 'selected' : '' ?>>Nonaktif</option></select>
    <button class="btn putih kecil"><?= icon('cari', 15) ?> Cari</button>
  </form>
  <div class="tabel-wrap"><table class="tabel">
    <thead><tr><th>Anggota</th><th>Nomor</th><th>Kelas</th><th class="tengah">Dipinjam</th><th class="tengah">Total pinjam</th><th class="kanan">Denda</th><th></th></tr></thead>
    <tbody>
    <?php foreach ($data as $a): ?>
      <tr>
        <td><div class="baris" style="flex-wrap:nowrap"><span class="av" style="width:34px;height:34px;font-size:13px;background:<?= $a['jenis'] === 'guru' ? 'var(--biru3)' : 'var(--kuning2)' ?>"><?= e(mb_strtoupper(mb_substr($a['nama'], 0, 1))) ?></span><a class="nama" href="<?= url('anggota.lihat', ['id' => $a['id']]) ?>"><?= e($a['nama']) ?></a></div></td>
        <td class="mono"><?= e($a['kode']) ?></td>
        <td><?= e($a['kelas']) ?></td>
        <td class="tengah"><?= $a['pinjam'] ? '<span class="chip ' . ($a['telat'] ? 'merah' : 'kuning') . '">' . (int) $a['pinjam'] . '</span>' : '<span class="muted">0</span>' ?></td>
        <td class="tengah"><?= (int) $a['total'] ?></td>
        <td class="kanan"><?= $a['denda'] ? '<span class="chip merah">' . rupiah($a['denda']) . '</span>' : '' ?></td>
        <td class="kanan nowrap"><a class="btn putih kecil" href="<?= url('sirkulasi', ['anggota' => $a['kode']]) ?>"><?= icon('pinjam', 15) ?> Layani</a></td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table><?php if (!$data): ?><div class="kosong">Anggota tidak ditemukan.</div><?php endif; ?></div>
</div>
<?php require __DIR__ . '/../../includes/footer.php'; ?>
