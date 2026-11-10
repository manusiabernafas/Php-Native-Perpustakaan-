<?php
$s = setting();
$st = q('SELECT (SELECT COUNT(*) FROM buku) judul, (SELECT COUNT(*) FROM eksemplar WHERE status <> "hilang") eks,
           (SELECT COUNT(*) FROM peminjaman WHERE tgl_kembali IS NULL) dipinjam,
           (SELECT COUNT(*) FROM peminjaman WHERE tgl_kembali IS NULL AND jatuh_tempo < CURDATE()) telat,
           (SELECT COUNT(*) FROM kunjungan WHERE DATE(waktu) = CURDATE()) kunjungan,
           (SELECT COUNT(*) FROM anggota WHERE aktif = 1) anggota')->fetch();
// Grafik peminjaman 14 hari terakhir
$per = array_column(q('SELECT DATE(tgl_pinjam) d, COUNT(*) n FROM peminjaman WHERE tgl_pinjam >= CURDATE() - INTERVAL 13 DAY GROUP BY d')->fetchAll(), 'n', 'd');
$seri = [];
for ($i = 13; $i >= 0; $i--) { $d = date('Y-m-d', strtotime("-$i day")); $seri[$d] = (int) ($per[$d] ?? 0); }
$maks = max(1, ...array_values($seri));
$hari = ['Min', 'Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab'];
$telat = q('SELECT p.*, a.nama, a.kelas, b.judul FROM peminjaman p JOIN anggota a ON a.id = p.anggota_id JOIN eksemplar e ON e.id = p.eksemplar_id
            JOIN buku b ON b.id = e.buku_id WHERE p.tgl_kembali IS NULL AND p.jatuh_tempo < CURDATE() ORDER BY p.jatuh_tempo LIMIT 6')->fetchAll();
$jatuhTempo = q('SELECT COUNT(*) FROM peminjaman WHERE tgl_kembali IS NULL AND jatuh_tempo BETWEEN CURDATE() AND CURDATE() + INTERVAL 2 DAY')->fetchColumn();
$populer = q('SELECT b.*, k.warna, COUNT(p.id) n FROM peminjaman p JOIN eksemplar e ON e.id = p.eksemplar_id JOIN buku b ON b.id = e.buku_id
              LEFT JOIN kategori k ON k.id = b.kategori_id WHERE p.tgl_pinjam >= CURDATE() - INTERVAL 30 DAY GROUP BY b.id ORDER BY n DESC LIMIT 5')->fetchAll();
$terbaru = q('SELECT p.*, a.nama, b.judul FROM peminjaman p JOIN anggota a ON a.id = p.anggota_id JOIN eksemplar e ON e.id = p.eksemplar_id JOIN buku b ON b.id = e.buku_id
              ORDER BY GREATEST(p.tgl_pinjam, COALESCE(p.tgl_kembali, p.tgl_pinjam)) DESC LIMIT 7')->fetchAll();
$jam = (int) date('G');
$title = ($jam < 11 ? 'Selamat pagi' : ($jam < 15 ? 'Selamat siang' : 'Selamat sore')) . ', ' . explode(' ', user()['nama'])[0];
$sub = tgl(date('Y-m-d')) . ' · ' . e($s['nama_perpus']);
$actions = '<a class="btn kuning" href="' . url('sirkulasi') . '">' . icon('pindai', 17) . ' Layani peminjaman</a><a class="btn putih" href="' . url('kunjungan') . '">' . icon('pintu', 17) . ' Buku tamu</a>';
require __DIR__ . '/../includes/header.php';
?>
<div class="grid g4">
  <div class="stat biru"><span class="ik"><?= icon('buku2', 24) ?></span><div><div class="l">Koleksi</div><div class="v"><?= number_format($st['judul'], 0, ',', '.') ?> <small style="font:500 13px var(--isi)" class="muted">judul</small></div><div class="kecil muted"><?= number_format($st['eks'], 0, ',', '.') ?> eksemplar</div></div></div>
  <div class="stat kuning"><span class="ik"><?= icon('pinjam', 24) ?></span><div><div class="l">Sedang dipinjam</div><div class="v"><?= (int) $st['dipinjam'] ?></div><div class="kecil muted"><?= (int) $jatuhTempo ?> jatuh tempo 3 hari ini</div></div></div>
  <div class="stat merah"><span class="ik"><?= icon('jam', 24) ?></span><div><div class="l">Terlambat</div><div class="v"><?= (int) $st['telat'] ?></div><div class="kecil"><a href="<?= url('pinjaman', ['f' => 'terlambat']) ?>">Lihat & ingatkan</a></div></div></div>
  <div class="stat hijau"><span class="ik"><?= icon('pintu', 24) ?></span><div><div class="l">Pengunjung hari ini</div><div class="v"><?= (int) $st['kunjungan'] ?></div><div class="kecil muted"><?= (int) $st['anggota'] ?> anggota aktif</div></div></div>
</div>

<div class="grid g21 mt">
  <div class="kartu">
    <div class="baris antara" style="margin-bottom:14px"><h3 class="m0">Peminjaman 14 hari terakhir</h3><a class="kecil" href="<?= url('laporan') ?>">Laporan</a></div>
    <div class="batang" aria-label="Grafik peminjaman harian">
      <?php foreach ($seri as $d => $n): ?>
        <div class="kol <?= $d === date('Y-m-d') ? 'hari-ini' : '' ?>" title="<?= tgl($d) ?>: <?= $n ?> peminjaman"><span class="v"><?= $n ?: '' ?></span><span class="isi" style="height:<?= max(2, $n / $maks * 100) ?>%"></span><span class="ket"><?= $hari[(int) date('w', strtotime($d))] ?></span></div>
      <?php endforeach; ?>
    </div>
  </div>
  <div class="kartu">
    <h3>Paling diminati bulan ini</h3>
    <div class="daftar">
      <?php foreach ($populer as $i => $b): ?>
        <a href="<?= url('buku.lihat', ['id' => $b['id']]) ?>" style="text-decoration:none;color:inherit"><?= sampul($b) ?><span class="grow" style="min-width:0"><b class="kecil" style="display:block"><?= e($b['judul']) ?></b><span class="kecil muted"><?= (int) $b['n'] ?>× dipinjam</span></span></a>
      <?php endforeach; ?>
      <?php if (!$populer): ?><span class="muted kecil">Belum ada peminjaman bulan ini.</span><?php endif; ?>
    </div>
  </div>
</div>

<div class="grid g2 mt">
  <div class="kartu rata">
    <div class="kartu-kepala"><h3>Terlambat dikembalikan</h3><a class="kecil" href="<?= url('pinjaman', ['f' => 'terlambat']) ?>">Semua</a></div>
    <div class="tabel-wrap"><table class="tabel"><tbody>
      <?php foreach ($telat as $r): ?><tr><td><b><?= e($r['nama']) ?></b><div class="kecil muted"><?= e($r['judul']) ?></div></td><td class="kanan"><span class="chip merah"><?= hari_telat($r['jatuh_tempo']) ?> hari</span></td></tr><?php endforeach; ?>
    </tbody></table><?php if (!$telat): ?><div class="kosong">Semua buku kembali tepat waktu.</div><?php endif; ?></div>
  </div>
  <div class="kartu rata">
    <div class="kartu-kepala"><h3>Aktivitas terbaru</h3></div>
    <div class="tabel-wrap"><table class="tabel"><tbody>
      <?php foreach ($terbaru as $r): $kembali = $r['tgl_kembali'] !== null; ?>
        <tr><td style="width:40px"><span class="chip <?= $kembali ? 'hijau' : 'biru' ?>" title="<?= $kembali ? 'Dikembalikan' : 'Dipinjam' ?>"><?= icon($kembali ? 'kembali2' : 'pinjam', 14) ?></span></td><td><b><?= e($r['nama']) ?></b> <?= $kembali ? 'mengembalikan' : 'meminjam' ?><div class="kecil muted"><?= e($r['judul']) ?></div></td><td class="kecil muted nowrap"><?= tgl($kembali ? $r['tgl_kembali'] : $r['tgl_pinjam'], false) ?></td></tr>
      <?php endforeach; ?>
    </tbody></table></div>
  </div>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
