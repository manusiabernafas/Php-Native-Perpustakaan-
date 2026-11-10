<?php
// Anggota mengecek pinjaman & denda sendiri dengan nomor anggota + tanggal lahir (siswa) atau nomor HP (guru)
$err = null;
$a = null;
$kode = strtoupper(trim($_POST['kode'] ?? ''));
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!batas_coba('cek_' . ($_SERVER['REMOTE_ADDR'] ?? ''), 10, 900)) {
        $err = 'Terlalu banyak percobaan. Coba lagi 15 menit lagi.';
    } else {
        $ver = trim($_POST['verifikasi'] ?? '');
        $c = q('SELECT * FROM anggota WHERE kode = ?', [$kode])->fetch();
        $cocok = $c && ($ver !== '' && (($c['tgl_lahir'] && $ver === $c['tgl_lahir']) || (preg_replace('/\D/', '', $ver) !== '' && preg_replace('/\D/', '', $ver) === preg_replace('/\D/', '', $c['no_hp']))));
        if (!$cocok) $err = 'Nomor anggota atau data verifikasi tidak cocok.';
        else $a = $c;
    }
}
if ($a) {
    $aktif = q('SELECT p.*, b.judul, b.pengarang, b.sampul, b.id buku_id, k.warna, e.kode kode_eks FROM peminjaman p JOIN eksemplar e ON e.id = p.eksemplar_id JOIN buku b ON b.id = e.buku_id
                LEFT JOIN kategori k ON k.id = b.kategori_id WHERE p.anggota_id = ? AND p.tgl_kembali IS NULL ORDER BY p.jatuh_tempo', [$a['id']])->fetchAll();
    $riwayat = q('SELECT p.*, b.judul FROM peminjaman p JOIN eksemplar e ON e.id = p.eksemplar_id JOIN buku b ON b.id = e.buku_id
                  WHERE p.anggota_id = ? AND p.tgl_kembali IS NOT NULL ORDER BY p.tgl_kembali DESC LIMIT 10', [$a['id']])->fetchAll();
    $denda = denda_anggota((int) $a['id']);
    [$maks] = aturan($a['jenis']);
}
$title = 'Pinjaman saya';
require __DIR__ . '/../includes/pub_header.php';
?>
<div class="wadah" style="margin-top:30px;max-width:860px">
<?php if (!$a): ?>
  <div class="kartu" style="max-width:460px;margin:0 auto">
    <h1 style="font-size:24px">Cek pinjaman saya</h1>
    <p class="muted" style="margin:6px 0 18px">Lihat buku yang sedang kamu pinjam, tanggal kembali, dan denda.</p>
    <?php if ($err): ?><div class="pesan error"><?= e($err) ?></div><?php endif; ?>
    <form method="post">
      <?= csrf_field() ?>
      <label class="f"><span>Nomor anggota</span><input name="kode" value="<?= e($kode) ?>" required placeholder="lihat di kartu anggota, mis. S260001" autocomplete="off"></label>
      <label class="f"><span>Tanggal lahir (siswa) atau nomor HP (guru)</span><input name="verifikasi" required placeholder="2010-03-17 atau 0812..." autocomplete="off"><small>Tanggal lahir ditulis tahun-bulan-tanggal, contoh 2010-03-17.</small></label>
      <button class="btn blok"><?= icon('cari', 17) ?> Lihat pinjaman</button>
    </form>
  </div>
<?php else: ?>
  <div class="kartu-anggota"><span class="av"><?= e(mb_strtoupper(mb_substr($a['nama'], 0, 1))) ?></span><div><h3><?= e($a['nama']) ?></h3><small><?= e($a['kode']) ?> · <?= $a['jenis'] === 'guru' ? 'Guru' : 'Siswa kelas ' . e($a['kelas']) ?> · boleh meminjam <?= $maks ?> buku</small></div></div>
  <?php if ($denda['tercatat'] + $denda['berjalan'] > 0): ?><div class="pesan error mt"><?= icon('koin') ?> <span>Denda belum dibayar: <b><?= rupiah($denda['tercatat'] + $denda['berjalan']) ?></b>. Segera kembalikan buku yang terlambat dan bayar di meja petugas.</span></div><?php endif; ?>
  <div class="kartu rata mt">
    <div class="kartu-kepala"><h3>Sedang dipinjam (<?= count($aktif) ?>)</h3></div>
    <?php foreach ($aktif as $p): $t = hari_telat($p['jatuh_tempo']); ?>
      <div class="item-buku" style="padding:14px 22px;border-bottom:1px solid var(--garis)">
        <?= sampul($p) ?>
        <div class="grow"><b><?= e($p['judul']) ?></b><div class="kecil muted"><?= e($p['pengarang']) ?> · dipinjam <?= tgl($p['tgl_pinjam']) ?></div>
          <div class="mt2"><?= $t ? '<span class="chip merah">Terlambat ' . $t . ' hari · denda ' . rupiah(denda_hitung($p['jatuh_tempo'])) . '</span>' : '<span class="chip hijau">Kembalikan sebelum ' . tgl($p['jatuh_tempo']) . '</span>' ?></div></div>
      </div>
    <?php endforeach; ?>
    <?php if (!$aktif): ?><div class="kosong">Tidak ada buku yang sedang dipinjam. Yuk cari bacaan baru di katalog!</div><?php endif; ?>
  </div>
  <div class="kartu rata mt">
    <div class="kartu-kepala"><h3>Riwayat terakhir</h3></div>
    <div class="tabel-wrap"><table class="tabel"><tbody>
      <?php foreach ($riwayat as $p): ?><tr><td><?= e($p['judul']) ?></td><td class="kecil muted nowrap"><?= tgl($p['tgl_pinjam'], false) ?> – <?= tgl($p['tgl_kembali'], false) ?></td><td class="kanan"><?= $p['denda'] ? '<span class="chip ' . ($p['denda_lunas'] ? 'abu' : 'merah') . '">' . rupiah($p['denda']) . ($p['denda_lunas'] ? ' lunas' : '') . '</span>' : '' ?></td></tr><?php endforeach; ?>
    </tbody></table><?php if (!$riwayat): ?><div class="kosong">Belum ada riwayat.</div><?php endif; ?></div>
  </div>
  <p class="tengah mt"><a href="<?= url('cek') ?>">Cek anggota lain</a></p>
<?php endif; ?>
</div>
<?php require __DIR__ . '/../includes/pub_footer.php'; ?>
