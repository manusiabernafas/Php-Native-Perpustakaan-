<?php
$id = (int) ($_GET['id'] ?? 0);
$a = q('SELECT * FROM anggota WHERE id = ?', [$id])->fetch();
if (!$a) { flash('Anggota tidak ditemukan.', 'error'); redirect('anggota'); }
[$maks, $lama] = aturan($a['jenis']);
$riwayat = q('SELECT p.*, b.judul, b.id buku_id, e.kode FROM peminjaman p JOIN eksemplar e ON e.id = p.eksemplar_id JOIN buku b ON b.id = e.buku_id
              WHERE p.anggota_id = ? ORDER BY p.tgl_kembali IS NULL DESC, p.tgl_pinjam DESC LIMIT 60', [$id])->fetchAll();
$denda = denda_anggota($id);
$kunjungan = (int) q('SELECT COUNT(*) FROM kunjungan WHERE anggota_id = ? AND waktu >= CURDATE() - INTERVAL 30 DAY', [$id])->fetchColumn();
$title = $a['nama'];
$sub = e($a['kode']) . ' · ' . ($a['jenis'] === 'guru' ? 'Guru' : 'Kelas ' . e($a['kelas'])) . ($a['aktif'] ? '' : ' · <span class="chip abu">nonaktif</span>');
$kembali = [url('anggota'), 'Anggota'];
$actions = '<a class="btn putih" target="_blank" href="' . url('anggota.kartu', ['id' => $id]) . '">' . icon('kartu', 16) . ' Kartu</a><a class="btn putih" href="' . url('anggota.form', ['id' => $id]) . '">' . icon('pena', 16) . ' Ubah</a><a class="btn" href="' . url('sirkulasi', ['anggota' => $a['kode']]) . '">' . icon('pinjam', 16) . ' Layani peminjaman</a>';
require __DIR__ . '/../../includes/header.php';
$aktif = array_filter($riwayat, fn($r) => !$r['tgl_kembali']);
?>
<div class="grid g4">
  <div class="stat biru"><span class="ik"><?= icon('pinjam', 22) ?></span><div><div class="l">Sedang dipinjam</div><div class="v"><?= count($aktif) ?>/<?= $maks ?></div></div></div>
  <div class="stat kuning"><span class="ik"><?= icon('buku2', 22) ?></span><div><div class="l">Total meminjam</div><div class="v"><?= (int) q('SELECT COUNT(*) FROM peminjaman WHERE anggota_id = ?', [$id])->fetchColumn() ?></div></div></div>
  <div class="stat <?= $denda['tercatat'] + $denda['berjalan'] ? 'merah' : 'hijau' ?>"><span class="ik"><?= icon('koin', 22) ?></span><div><div class="l">Denda belum dibayar</div><div class="v" style="font-size:20px"><?= rupiah($denda['tercatat'] + $denda['berjalan']) ?></div></div></div>
  <div class="stat hijau"><span class="ik"><?= icon('pintu', 22) ?></span><div><div class="l">Kunjungan 30 hari</div><div class="v"><?= $kunjungan ?></div></div></div>
</div>
<div class="kartu rata mt">
  <div class="kartu-kepala"><h3>Riwayat peminjaman</h3></div>
  <div class="tabel-wrap"><table class="tabel">
    <thead><tr><th>Buku</th><th>Dipinjam</th><th>Jatuh tempo</th><th>Kembali</th><th>Keterangan</th></tr></thead>
    <tbody>
    <?php foreach ($riwayat as $r): $t = $r['tgl_kembali'] ? hari_telat($r['jatuh_tempo'], $r['tgl_kembali']) : hari_telat($r['jatuh_tempo']); ?>
      <tr>
        <td><a class="nama" href="<?= url('buku.lihat', ['id' => $r['buku_id']]) ?>"><?= e($r['judul']) ?></a><div class="kecil muted mono"><?= e($r['kode']) ?></div></td>
        <td class="nowrap"><?= tgl($r['tgl_pinjam'], false) ?></td><td class="nowrap"><?= tgl($r['jatuh_tempo'], false) ?></td>
        <td class="nowrap"><?= $r['tgl_kembali'] ? tgl($r['tgl_kembali'], false) : '<span class="chip ' . ($t ? 'merah' : 'kuning') . '">' . ($t ? "terlambat $t hari" : 'dipinjam') . '</span>' ?></td>
        <td><?= $r['denda'] ? '<span class="chip ' . ($r['denda_lunas'] ? 'abu' : 'merah') . '">denda ' . rupiah($r['denda']) . ($r['denda_lunas'] ? ' lunas' : '') . '</span>' : '' ?></td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table><?php if (!$riwayat): ?><div class="kosong">Belum pernah meminjam.</div><?php endif; ?></div>
</div>
<div class="baris mt">
  <form method="post" action="<?= url('anggota.aksi') ?>" data-yakin="<?= $a['aktif'] ? 'Nonaktifkan anggota ini?' : 'Aktifkan kembali?' ?>"><?= csrf_field() ?><input type="hidden" name="aksi" value="aktif"><input type="hidden" name="id" value="<?= $id ?>"><button class="tautan kecil"><?= $a['aktif'] ? 'Nonaktifkan (lulus / pindah)' : 'Aktifkan kembali' ?></button></form>
  <?php if (is_admin() && !$riwayat): ?><form method="post" action="<?= url('anggota.aksi') ?>" data-yakin="Hapus anggota ini?"><?= csrf_field() ?><input type="hidden" name="aksi" value="hapus"><input type="hidden" name="id" value="<?= $id ?>"><button class="tautan merah kecil">Hapus anggota</button></form><?php endif; ?>
</div>
<?php require __DIR__ . '/../../includes/footer.php'; ?>
