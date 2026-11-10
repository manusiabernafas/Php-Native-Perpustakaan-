<?php
$data = q('SELECT p.*, a.nama, a.kode kode_anggota, a.kelas, a.id anggota_id, b.judul FROM peminjaman p JOIN anggota a ON a.id = p.anggota_id
           JOIN eksemplar e ON e.id = p.eksemplar_id JOIN buku b ON b.id = e.buku_id
           WHERE p.tgl_kembali IS NOT NULL AND p.denda > 0 AND p.denda_lunas = 0 ORDER BY a.nama, p.tgl_kembali')->fetchAll();
$berjalan = q('SELECT p.jatuh_tempo FROM peminjaman p WHERE p.tgl_kembali IS NULL AND p.jatuh_tempo < CURDATE()')->fetchAll();
$totBerjalan = array_sum(array_map(fn($r) => denda_hitung($r['jatuh_tempo']), $berjalan));
$bulan = q("SELECT COALESCE(SUM(denda),0) FROM peminjaman WHERE denda_lunas = 1 AND denda > 0 AND DATE_FORMAT(tgl_kembali, '%Y-%m') = DATE_FORMAT(CURDATE(), '%Y-%m')")->fetchColumn();
$title = 'Denda';
$sub = 'Denda keterlambatan ' . rupiah(setting()['denda_per_hari']) . ' per hari, dihitung saat buku dikembalikan';
require __DIR__ . '/../../includes/header.php';
?>
<div class="grid g3">
  <div class="stat merah"><span class="ik"><?= icon('koin', 24) ?></span><div><div class="l">Belum dibayar</div><div class="v"><?= rupiah(array_sum(array_column($data, 'denda'))) ?></div></div></div>
  <div class="stat kuning"><span class="ik"><?= icon('jam', 24) ?></span><div><div class="l">Perkiraan dari buku terlambat</div><div class="v"><?= rupiah($totBerjalan) ?></div></div></div>
  <div class="stat hijau"><span class="ik"><?= icon('centang', 24) ?></span><div><div class="l">Diterima bulan ini</div><div class="v"><?= rupiah($bulan) ?></div></div></div>
</div>
<div class="kartu rata mt">
  <div class="kartu-kepala"><h3>Denda belum dibayar</h3></div>
  <div class="tabel-wrap"><table class="tabel">
    <thead><tr><th>Anggota</th><th>Buku</th><th>Dikembalikan</th><th class="kanan">Denda</th><th></th></tr></thead>
    <tbody>
    <?php foreach ($data as $r): ?>
      <tr>
        <td><a class="nama" href="<?= url('anggota.lihat', ['id' => $r['anggota_id']]) ?>"><?= e($r['nama']) ?></a><div class="kecil muted"><?= e($r['kode_anggota']) ?> · <?= e($r['kelas']) ?></div></td>
        <td><?= e($r['judul']) ?><div class="kecil muted">terlambat <?= hari_telat($r['jatuh_tempo'], $r['tgl_kembali']) ?> hari</div></td>
        <td class="nowrap"><?= tgl($r['tgl_kembali'], false) ?></td>
        <td class="kanan tebal"><?= rupiah($r['denda']) ?></td>
        <td class="kanan nowrap">
          <form method="post" action="<?= url('sirkulasi.aksi') ?>" style="display:inline"><?= csrf_field() ?><input type="hidden" name="aksi" value="bayar"><input type="hidden" name="kembali" value="denda"><input type="hidden" name="id[]" value="<?= $r['id'] ?>"><button class="btn hijau kecil">Lunas</button></form>
          <?php if (is_admin()): ?><form method="post" action="<?= url('sirkulasi.aksi') ?>" style="display:inline" data-yakin="Bebaskan denda ini?"><?= csrf_field() ?><input type="hidden" name="aksi" value="hapus_denda"><input type="hidden" name="id" value="<?= $r['id'] ?>"><button class="tautan kecil">Bebaskan</button></form><?php endif; ?>
        </td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table><?php if (!$data): ?><div class="kosong">Tidak ada denda yang belum dibayar.</div><?php endif; ?></div>
</div>
<?php require __DIR__ . '/../../includes/footer.php'; ?>
