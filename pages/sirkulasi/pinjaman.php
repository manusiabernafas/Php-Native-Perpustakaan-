<?php
$s = setting();
$f = in_array($_GET['f'] ?? '', ['terlambat', 'riwayat'], true) ? $_GET['f'] : 'aktif';
$cari = trim($_GET['q'] ?? '');
$w = [$f === 'riwayat' ? 'p.tgl_kembali IS NOT NULL' : 'p.tgl_kembali IS NULL'];
$p = [];
if ($f === 'terlambat') $w[] = 'p.jatuh_tempo < CURDATE()';
if ($cari !== '') { $w[] = '(a.nama LIKE ? OR a.kode LIKE ? OR b.judul LIKE ? OR e.kode LIKE ?)'; array_push($p, "%$cari%", "%$cari%", "%$cari%", "%$cari%"); }
$data = q('SELECT p.*, a.nama, a.kode kode_anggota, a.kelas, a.no_hp, a.id anggota_id, b.judul, e.kode kode_eks FROM peminjaman p
           JOIN anggota a ON a.id = p.anggota_id JOIN eksemplar e ON e.id = p.eksemplar_id JOIN buku b ON b.id = e.buku_id
           WHERE ' . implode(' AND ', $w) . ' ORDER BY ' . ($f === 'riwayat' ? 'p.tgl_kembali DESC' : 'p.jatuh_tempo') . ' LIMIT 300', $p)->fetchAll();
$n = q('SELECT SUM(tgl_kembali IS NULL) aktif, SUM(tgl_kembali IS NULL AND jatuh_tempo < CURDATE()) telat FROM peminjaman')->fetch();
$title = 'Peminjaman';
$sub = (int) $n['aktif'] . ' buku sedang dipinjam · ' . (int) $n['telat'] . ' terlambat';
$actions = '<a class="btn putih" href="' . url('laporan', ['csv' => 'pinjaman']) . '">' . icon('unduh', 16) . ' Unduh CSV</a>';
require __DIR__ . '/../../includes/header.php';
$wa = function ($r) use ($s) {
    $no = preg_replace('/\D/', '', $r['no_hp']);
    if ($no === '') return '';
    if (str_starts_with($no, '0')) $no = '62' . substr($no, 1);
    $pesan = "Halo {$r['nama']}, ini pengingat dari {$s['nama_perpus']}. Buku \"{$r['judul']}\" sudah melewati batas kembali (" . tgl($r['jatuh_tempo']) . "). Mohon segera dikembalikan ya. Terima kasih.";
    return '<a class="btn putih kecil" target="_blank" rel="noopener" href="https://wa.me/' . $no . '?text=' . rawurlencode($pesan) . '">' . icon('kirim', 15) . ' Ingatkan</a>';
};
?>
<div class="baris antara" style="margin-bottom:0">
  <nav class="tab-nav">
    <?php foreach (['aktif' => 'Sedang dipinjam', 'terlambat' => 'Terlambat', 'riwayat' => 'Riwayat'] as $k => $l): ?><a href="<?= url('pinjaman', ['f' => $k]) ?>" class="<?= $f === $k ? 'aktif' : '' ?>"><?= $l ?><?= $k === 'terlambat' && $n['telat'] ? ' (' . (int) $n['telat'] . ')' : '' ?></a><?php endforeach; ?>
  </nav>
  <form class="filter" style="margin-bottom:18px"><input type="hidden" name="page" value="pinjaman"><input type="hidden" name="f" value="<?= $f ?>"><input class="input" name="q" value="<?= e($cari) ?>" placeholder="Cari anggota / judul / kode"><button class="btn putih kecil"><?= icon('cari', 15) ?></button></form>
</div>
<div class="kartu rata">
  <div class="tabel-wrap"><table class="tabel">
    <thead><tr><th>Anggota</th><th>Buku</th><th>Dipinjam</th><th><?= $f === 'riwayat' ? 'Dikembalikan' : 'Jatuh tempo' ?></th><th>Status</th><th></th></tr></thead>
    <tbody>
    <?php foreach ($data as $r): $t = $f === 'riwayat' ? hari_telat($r['jatuh_tempo'], $r['tgl_kembali']) : hari_telat($r['jatuh_tempo']); ?>
      <tr>
        <td><a class="nama" href="<?= url('anggota.lihat', ['id' => $r['anggota_id']]) ?>"><?= e($r['nama']) ?></a><div class="kecil muted"><?= e($r['kode_anggota']) ?> · <?= e($r['kelas']) ?></div></td>
        <td><?= e($r['judul']) ?><div class="kecil muted mono"><?= e($r['kode_eks']) ?></div></td>
        <td class="nowrap"><?= tgl($r['tgl_pinjam'], false) ?></td>
        <td class="nowrap"><?= tgl($f === 'riwayat' ? $r['tgl_kembali'] : $r['jatuh_tempo'], false) ?></td>
        <td><?php if ($f === 'riwayat'): ?><?= $r['denda'] ? '<span class="chip ' . ($r['denda_lunas'] ? 'abu' : 'merah') . '">Denda ' . rupiah($r['denda']) . ($r['denda_lunas'] ? ' lunas' : '') . '</span>' : '<span class="chip hijau">Tepat waktu</span>' ?><?= $r['kondisi_kembali'] && $r['kondisi_kembali'] !== 'baik' ? ' <span class="chip oranye">' . e($r['kondisi_kembali']) . '</span>' : '' ?>
            <?php else: ?><?= $t ? '<span class="chip merah">Terlambat ' . $t . ' hari</span>' : '<span class="chip hijau">' . hari_telat(date('Y-m-d'), $r['jatuh_tempo']) . ' hari lagi</span>' ?><?= $r['perpanjang'] ? ' <span class="chip biru">diperpanjang</span>' : '' ?><?php endif; ?></td>
        <td class="kanan nowrap">
          <?php if ($f !== 'riwayat' && $t): ?><?= $wa($r) ?><?php endif; ?>
          <?php if ($f !== 'riwayat' && !$t && $r['perpanjang'] < (int) $s['maks_perpanjang']): ?><form method="post" action="<?= url('sirkulasi.aksi') ?>" style="display:inline"><?= csrf_field() ?><input type="hidden" name="aksi" value="perpanjang"><input type="hidden" name="kembali" value="pinjaman"><input type="hidden" name="id" value="<?= $r['id'] ?>"><button class="btn putih kecil">Perpanjang</button></form><?php endif; ?>
        </td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table><?php if (!$data): ?><div class="kosong"><?= $f === 'terlambat' ? 'Tidak ada yang terlambat. Mantap!' : 'Tidak ada data.' ?></div><?php endif; ?></div>
</div>
<?php require __DIR__ . '/../../includes/footer.php'; ?>
