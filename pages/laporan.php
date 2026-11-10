<?php
$bln = preg_match('/^\d{4}-\d{2}$/', $_GET['bulan'] ?? '') ? $_GET['bulan'] : date('Y-m');
$dari = "$bln-01";
$sampai = date('Y-m-t', strtotime($dari));
$r = [$dari, $sampai];

if (!empty($_GET['csv'])) {
    $j = $_GET['csv'];
    if ($j === 'pinjaman') {
        $rows = q('SELECT a.kode, a.nama, a.kelas, e.kode kode_buku, b.judul, p.tgl_pinjam, p.jatuh_tempo, p.tgl_kembali, p.denda, p.denda_lunas
                   FROM peminjaman p JOIN anggota a ON a.id = p.anggota_id JOIN eksemplar e ON e.id = p.eksemplar_id JOIN buku b ON b.id = e.buku_id
                   WHERE p.tgl_kembali IS NULL OR DATE(p.tgl_pinjam) BETWEEN ? AND ? ORDER BY p.tgl_pinjam', $r)->fetchAll(PDO::FETCH_NUM);
        kirim_csv("peminjaman-$bln.csv", array_merge([['No anggota', 'Nama', 'Kelas', 'Kode buku', 'Judul', 'Tgl pinjam', 'Jatuh tempo', 'Tgl kembali', 'Denda', 'Denda lunas']], $rows));
    }
    if ($j === 'kunjungan') {
        $rows = q('SELECT k.waktu, COALESCE(a.nama, k.nama_tamu), COALESCE(a.kelas, "Tamu"), k.keperluan FROM kunjungan k LEFT JOIN anggota a ON a.id = k.anggota_id
                   WHERE DATE(k.waktu) BETWEEN ? AND ? ORDER BY k.waktu', $r)->fetchAll(PDO::FETCH_NUM);
        kirim_csv("kunjungan-$bln.csv", array_merge([['Waktu', 'Nama', 'Kelas', 'Keperluan']], $rows));
    }
    if ($j === 'koleksi') {
        $rows = q('SELECT e.kode, b.judul, b.pengarang, b.penerbit, b.tahun, b.isbn, k.kode, b.rak, e.status, e.sumber FROM eksemplar e JOIN buku b ON b.id = e.buku_id
                   LEFT JOIN kategori k ON k.id = b.kategori_id ORDER BY e.kode')->fetchAll(PDO::FETCH_NUM);
        kirim_csv('inventaris-koleksi-' . date('Y-m-d') . '.csv', array_merge([['Kode', 'Judul', 'Pengarang', 'Penerbit', 'Tahun', 'ISBN', 'DDC', 'Rak', 'Status', 'Sumber']], $rows));
    }
}

$ring = q('SELECT (SELECT COUNT(*) FROM peminjaman WHERE DATE(tgl_pinjam) BETWEEN ? AND ?) pinjam,
              (SELECT COUNT(*) FROM peminjaman WHERE DATE(tgl_kembali) BETWEEN ? AND ?) kembali,
              (SELECT COUNT(*) FROM peminjaman WHERE DATE(tgl_kembali) BETWEEN ? AND ? AND DATE(tgl_kembali) > jatuh_tempo) telat,
              (SELECT COUNT(*) FROM kunjungan WHERE DATE(waktu) BETWEEN ? AND ?) kunjungan,
              (SELECT COALESCE(SUM(denda),0) FROM peminjaman WHERE DATE(tgl_kembali) BETWEEN ? AND ? AND denda_lunas = 1) denda', array_merge($r, $r, $r, $r, $r))->fetch();
$buku = q('SELECT b.*, k.warna, COUNT(*) n FROM peminjaman p JOIN eksemplar e ON e.id = p.eksemplar_id JOIN buku b ON b.id = e.buku_id LEFT JOIN kategori k ON k.id = b.kategori_id
           WHERE DATE(p.tgl_pinjam) BETWEEN ? AND ? GROUP BY b.id ORDER BY n DESC LIMIT 10', $r)->fetchAll();
$pembaca = q('SELECT a.nama, a.kelas, COUNT(*) n FROM peminjaman p JOIN anggota a ON a.id = p.anggota_id WHERE DATE(p.tgl_pinjam) BETWEEN ? AND ? GROUP BY a.id ORDER BY n DESC LIMIT 10', $r)->fetchAll();
$kelas = q('SELECT a.kelas, COUNT(DISTINCT p.id) pinjam, COUNT(DISTINCT a.id) pembaca FROM peminjaman p JOIN anggota a ON a.id = p.anggota_id
            WHERE DATE(p.tgl_pinjam) BETWEEN ? AND ? GROUP BY a.kelas ORDER BY pinjam DESC', $r)->fetchAll();
$kat = q('SELECT k.nama, COUNT(*) n FROM peminjaman p JOIN eksemplar e ON e.id = p.eksemplar_id JOIN buku b ON b.id = e.buku_id JOIN kategori k ON k.id = b.kategori_id
          WHERE DATE(p.tgl_pinjam) BETWEEN ? AND ? GROUP BY k.id ORDER BY n DESC', $r)->fetchAll();
$maksKat = max(1, ...array_column($kat, 'n') ?: [0]);
$bulanList = array_map(fn($i) => date('Y-m', strtotime(date('Y-m-01') . " -$i month")), range(0, 11));
$title = 'Laporan perpustakaan';
$sub = 'Periode ' . tgl($dari) . ' – ' . tgl($sampai);
$actions = '<a class="btn putih" href="' . url('laporan', ['bulan' => $bln, 'csv' => 'pinjaman']) . '">' . icon('unduh', 16) . ' Peminjaman</a><a class="btn putih" href="' . url('laporan', ['bulan' => $bln, 'csv' => 'kunjungan']) . '">' . icon('unduh', 16) . ' Kunjungan</a><a class="btn putih" href="' . url('laporan', ['csv' => 'koleksi']) . '">' . icon('unduh', 16) . ' Inventaris</a><button class="btn" onclick="print()">' . icon('cetak', 16) . ' Cetak</button>';
require __DIR__ . '/../includes/header.php';
?>
<form class="filter no-print" data-auto style="margin-bottom:18px"><input type="hidden" name="page" value="laporan"><select class="input" name="bulan" aria-label="Bulan"><?php foreach ($bulanList as $b): ?><option value="<?= $b ?>" <?= $b === $bln ? 'selected' : '' ?>><?= BULAN_ID[(int) substr($b, 5)] . ' ' . substr($b, 0, 4) ?></option><?php endforeach; ?></select></form>
<div class="grid g4">
  <div class="stat biru"><span class="ik"><?= icon('pinjam', 22) ?></span><div><div class="l">Peminjaman</div><div class="v"><?= (int) $ring['pinjam'] ?></div></div></div>
  <div class="stat hijau"><span class="ik"><?= icon('kembali2', 22) ?></span><div><div class="l">Pengembalian</div><div class="v"><?= (int) $ring['kembali'] ?></div><div class="kecil muted"><?= (int) $ring['telat'] ?> terlambat</div></div></div>
  <div class="stat kuning"><span class="ik"><?= icon('pintu', 22) ?></span><div><div class="l">Kunjungan</div><div class="v"><?= number_format($ring['kunjungan'], 0, ',', '.') ?></div></div></div>
  <div class="stat merah"><span class="ik"><?= icon('koin', 22) ?></span><div><div class="l">Denda diterima</div><div class="v" style="font-size:20px"><?= rupiah($ring['denda']) ?></div></div></div>
</div>
<div class="grid g2 mt">
  <div class="kartu rata"><div class="kartu-kepala"><h3>10 buku terpopuler</h3></div>
    <div class="tabel-wrap"><table class="tabel"><tbody><?php foreach ($buku as $i => $b): ?><tr><td class="tebal" style="width:30px"><?= $i + 1 ?></td><td><?= e($b['judul']) ?><div class="kecil muted"><?= e($b['pengarang']) ?></div></td><td class="kanan tebal"><?= (int) $b['n'] ?>×</td></tr><?php endforeach; ?></tbody></table><?php if (!$buku): ?><div class="kosong">Belum ada data.</div><?php endif; ?></div></div>
  <div class="kartu rata"><div class="kartu-kepala"><h3>10 pembaca teraktif</h3></div>
    <div class="tabel-wrap"><table class="tabel"><tbody><?php foreach ($pembaca as $i => $a): ?><tr><td class="tebal" style="width:30px"><?= $i + 1 ?></td><td><?= e($a['nama']) ?><div class="kecil muted"><?= e($a['kelas']) ?></div></td><td class="kanan tebal"><?= (int) $a['n'] ?> buku</td></tr><?php endforeach; ?></tbody></table><?php if (!$pembaca): ?><div class="kosong">Belum ada data.</div><?php endif; ?></div></div>
</div>
<div class="grid g2 mt">
  <div class="kartu"><h3>Peminjaman per kategori</h3>
    <div class="daftar"><?php foreach ($kat as $k): ?><div><span style="width:44%" class="kecil"><?= e($k['nama']) ?></span><span class="grow" style="height:10px;background:var(--latar);border-radius:999px;overflow:hidden"><i style="display:block;height:100%;width:<?= $k['n'] / $maksKat * 100 ?>%;background:var(--biru);border-radius:999px"></i></span><b class="kecil" style="width:34px;text-align:right"><?= (int) $k['n'] ?></b></div><?php endforeach; ?></div></div>
  <div class="kartu rata"><div class="kartu-kepala"><h3>Per kelas</h3></div>
    <div class="tabel-wrap"><table class="tabel"><thead><tr><th>Kelas</th><th class="kanan">Peminjaman</th><th class="kanan">Pembaca</th></tr></thead><tbody><?php foreach ($kelas as $k): ?><tr><td class="tebal"><?= e($k['kelas']) ?></td><td class="kanan"><?= (int) $k['pinjam'] ?></td><td class="kanan"><?= (int) $k['pembaca'] ?></td></tr><?php endforeach; ?></tbody></table></div></div>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
