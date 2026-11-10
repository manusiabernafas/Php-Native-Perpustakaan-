<?php
$s = setting();
$tab = ($_GET['tab'] ?? '') === 'kembali' ? 'kembali' : 'pinjam';
$a = null;
$kode = strtoupper(trim($_GET['anggota'] ?? ''));
if ($kode !== '') {
    $a = q('SELECT * FROM anggota WHERE kode = ?', [$kode])->fetch();
    // Cari juga berdasarkan nama bila petugas mengetik nama
    if (!$a) {
        $cocok = q('SELECT * FROM anggota WHERE nama LIKE ? AND aktif = 1 ORDER BY nama LIMIT 8', ['%' . $_GET['anggota'] . '%'])->fetchAll();
        if (count($cocok) === 1) redirect('sirkulasi', ['anggota' => $cocok[0]['kode']]);
    }
}
if ($a) {
    [$maks, $lama] = aturan($a['jenis']);
    $aktif = q('SELECT p.*, b.judul, b.pengarang, b.sampul, k.warna, e.kode kode_eks FROM peminjaman p JOIN eksemplar e ON e.id = p.eksemplar_id JOIN buku b ON b.id = e.buku_id
                LEFT JOIN kategori k ON k.id = b.kategori_id WHERE p.anggota_id = ? AND p.tgl_kembali IS NULL ORDER BY p.jatuh_tempo', [$a['id']])->fetchAll();
    $denda = denda_anggota((int) $a['id']);
    $dendaList = q('SELECT p.id, p.denda, b.judul FROM peminjaman p JOIN eksemplar e ON e.id = p.eksemplar_id JOIN buku b ON b.id = e.buku_id
                    WHERE p.anggota_id = ? AND p.tgl_kembali IS NOT NULL AND p.denda > 0 AND p.denda_lunas = 0', [$a['id']])->fetchAll();
    $telat = array_filter($aktif, fn($p) => $p['jatuh_tempo'] < date('Y-m-d'));
    $bisa = $a['aktif'] && count($aktif) < $maks && !$telat && $denda['tercatat'] < (int) $s['batas_denda'];
}
$terakhir = null;
if ($tab === 'kembali' && !empty($_SESSION['kembali_terakhir'])) {
    $terakhir = q('SELECT p.*, a.nama, a.kode kode_anggota, b.judul, b.pengarang, b.sampul, k.warna FROM peminjaman p JOIN anggota a ON a.id = p.anggota_id
                   JOIN eksemplar e ON e.id = p.eksemplar_id JOIN buku b ON b.id = e.buku_id LEFT JOIN kategori k ON k.id = b.kategori_id WHERE p.id = ?', [$_SESSION['kembali_terakhir']])->fetch();
}
$hariIni = q('SELECT SUM(DATE(tgl_pinjam) = CURDATE()) pinjam, SUM(DATE(tgl_kembali) = CURDATE()) kembali FROM peminjaman WHERE tgl_pinjam >= CURDATE() - INTERVAL 60 DAY OR DATE(tgl_kembali) = CURDATE()')->fetch();
$title = 'Pinjam & kembali';
$sub = 'Pindai kartu anggota dan barcode buku, atau ketik kodenya lalu tekan Enter · hari ini ' . (int) $hariIni['pinjam'] . ' dipinjam, ' . (int) $hariIni['kembali'] . ' dikembalikan';
require __DIR__ . '/../../includes/header.php';
?>
<nav class="tab-nav">
  <a href="<?= url('sirkulasi') ?>" class="<?= $tab === 'pinjam' ? 'aktif' : '' ?>"><?= icon('pinjam', 16) ?> Peminjaman</a>
  <a href="<?= url('sirkulasi', ['tab' => 'kembali']) ?>" class="<?= $tab === 'kembali' ? 'aktif' : '' ?>"><?= icon('kembali2', 16) ?> Pengembalian</a>
</nav>

<?php if ($tab === 'pinjam'): ?>
<div class="grid g12">
  <div class="tumpuk" style="align-content:start">
    <form method="get" class="kartu pindai-box">
      <input type="hidden" name="page" value="sirkulasi">
      <label class="f m0"><span>1. Pindai kartu anggota</span>
        <input class="input besar" name="anggota" value="<?= e($_GET['anggota'] ?? '') ?>" placeholder="Kode / nama anggota" autocomplete="off" <?= $a ? '' : 'data-pindai' ?> required></label>
      <button class="btn blok mt2"><?= icon('cari', 17) ?> Cari anggota</button>
    </form>
    <?php if ($kode !== '' && !$a): ?>
      <div class="kartu">
        <?php if (!empty($cocok)): ?>
          <h3>Pilih anggota</h3>
          <div class="daftar"><?php foreach ($cocok as $c): ?><a href="<?= url('sirkulasi', ['anggota' => $c['kode']]) ?>" style="text-decoration:none;color:inherit"><span class="av"><?= e(mb_substr($c['nama'], 0, 1)) ?></span><span class="grow"><b><?= e($c['nama']) ?></b><div class="kecil muted"><?= e($c['kode']) ?> · <?= e($c['kelas']) ?></div></span></a><?php endforeach; ?></div>
        <?php else: ?><div class="pesan error m0"><?= icon('awas') ?> <span>Anggota "<?= e($_GET['anggota']) ?>" tidak ditemukan.</span></div><?php endif; ?>
      </div>
    <?php endif; ?>
    <?php if ($a): ?>
      <div class="kartu-anggota"><span class="av"><?= e(mb_strtoupper(mb_substr($a['nama'], 0, 1))) ?></span><div><h3><?= e($a['nama']) ?></h3><small><?= e($a['kode']) ?> · <?= $a['jenis'] === 'guru' ? 'Guru' : 'Kelas ' . e($a['kelas']) ?></small></div></div>
      <div class="grid g2">
        <div class="stat biru"><div><div class="l">Dipinjam</div><div class="v"><?= count($aktif) ?>/<?= $maks ?></div></div></div>
        <div class="stat <?= $denda['tercatat'] + $denda['berjalan'] ? 'merah' : 'hijau' ?>"><div><div class="l">Denda</div><div class="v" style="font-size:20px"><?= rupiah($denda['tercatat'] + $denda['berjalan']) ?></div></div></div>
      </div>
      <?php if ($dendaList): ?>
        <form method="post" action="<?= url('sirkulasi.aksi') ?>" class="kartu" data-yakin="Catat pembayaran denda <?= rupiah(array_sum(array_column($dendaList, 'denda'))) ?>?">
          <?= csrf_field() ?><input type="hidden" name="aksi" value="bayar"><input type="hidden" name="anggota" value="<?= e($a['kode']) ?>">
          <h3>Denda belum dibayar</h3>
          <div class="daftar kecil"><?php foreach ($dendaList as $d): ?><div><input type="hidden" name="id[]" value="<?= $d['id'] ?>"><span class="grow"><?= e($d['judul']) ?></span><b><?= rupiah($d['denda']) ?></b></div><?php endforeach; ?></div>
          <button class="btn hijau blok mt2"><?= icon('koin', 17) ?> Terima pembayaran <?= rupiah(array_sum(array_column($dendaList, 'denda'))) ?></button>
        </form>
      <?php endif; ?>
    <?php endif; ?>
  </div>

  <div class="tumpuk" style="align-content:start">
    <?php if ($a): ?>
      <?php if (!$a['aktif']): ?><div class="pesan error m0"><?= icon('awas') ?> <span>Keanggotaan tidak aktif.</span></div>
      <?php elseif ($telat): ?><div class="pesan error m0"><?= icon('awas') ?> <span>Ada <?= count($telat) ?> buku terlambat. Kembalikan dulu sebelum meminjam lagi.</span></div>
      <?php elseif ($denda['tercatat'] >= (int) $s['batas_denda']): ?><div class="pesan error m0"><?= icon('awas') ?> <span>Denda melebihi batas <?= rupiah($s['batas_denda']) ?>. Lunasi dulu.</span></div>
      <?php elseif (count($aktif) >= $maks): ?><div class="pesan info m0"><?= icon('info') ?> <span>Sudah meminjam <?= $maks ?> buku (batas maksimal).</span></div><?php endif; ?>
      <form method="post" action="<?= url('sirkulasi.aksi') ?>" class="kartu pindai-box">
        <?= csrf_field() ?><input type="hidden" name="aksi" value="pinjam"><input type="hidden" name="anggota_id" value="<?= $a['id'] ?>">
        <label class="f m0"><span>2. Pindai barcode buku yang dipinjam</span>
          <input class="input besar" name="kode" placeholder="mis. B0001-1" autocomplete="off" required <?= $bisa ? 'data-pindai' : 'disabled' ?>></label>
        <div class="baris antara mt2"><span class="kecil muted">Lama pinjam <?= $lama ?> hari · kembali <?= tgl(date('Y-m-d', strtotime("+$lama day"))) ?></span><button class="btn" <?= $bisa ? '' : 'disabled' ?>><?= icon('pinjam', 17) ?> Pinjamkan</button></div>
      </form>
      <div class="kartu rata">
        <div class="kartu-kepala"><h3>Sedang dipinjam</h3><a class="kecil" href="<?= url('anggota.lihat', ['id' => $a['id']]) ?>">Riwayat lengkap</a></div>
        <?php foreach ($aktif as $p): $t = hari_telat($p['jatuh_tempo']); ?>
          <div class="item-buku" style="padding:14px 22px;border-bottom:1px solid var(--garis)">
            <?= sampul($p) ?>
            <div class="grow"><b><?= e($p['judul']) ?></b><div class="kecil muted mono"><?= e($p['kode_eks']) ?> · dipinjam <?= tgl($p['tgl_pinjam'], false) ?><?= $p['perpanjang'] ? ' · diperpanjang' : '' ?></div>
              <div class="mt2"><?= $t ? '<span class="chip merah">Terlambat ' . $t . ' hari · ' . rupiah(denda_hitung($p['jatuh_tempo'])) . '</span>' : '<span class="chip hijau">Kembali ' . tgl($p['jatuh_tempo'], false) . '</span>' ?></div></div>
            <?php if (!$t && $p['perpanjang'] < (int) $s['maks_perpanjang']): ?>
              <form method="post" action="<?= url('sirkulasi.aksi') ?>"><?= csrf_field() ?><input type="hidden" name="aksi" value="perpanjang"><input type="hidden" name="id" value="<?= $p['id'] ?>"><button class="btn putih kecil">Perpanjang</button></form>
            <?php endif; ?>
          </div>
        <?php endforeach; ?>
        <?php if (!$aktif): ?><div class="kosong">Belum ada buku yang dipinjam.</div><?php endif; ?>
      </div>
    <?php else: ?>
      <div class="kartu kosong" style="padding:60px 20px">
        <div style="color:var(--biru)"><?= icon('pindai', 54) ?></div>
        <h3 style="margin:12px 0 6px">Mulai dengan memindai kartu anggota</h3>
        <p class="m0">Scanner barcode USB bekerja seperti keyboard: arahkan ke kartu, kode terisi, lalu otomatis Enter.</p>
      </div>
    <?php endif; ?>
  </div>
</div>

<?php else: ?>
<div class="grid g12">
  <form method="post" action="<?= url('sirkulasi.aksi') ?>" class="kartu pindai-box" style="align-self:start">
    <?= csrf_field() ?><input type="hidden" name="aksi" value="kembali">
    <label class="f"><span>Pindai barcode buku yang dikembalikan</span><input class="input besar" name="kode" placeholder="mis. B0001-1" autocomplete="off" required data-pindai></label>
    <label class="f"><span>Kondisi buku</span><select name="kondisi"><option value="baik">Baik</option><option value="rusak">Rusak (tidak bisa dipinjam lagi)</option><option value="hilang">Hilang</option></select></label>
    <button class="btn blok"><?= icon('kembali2', 17) ?> Proses pengembalian</button>
  </form>
  <div>
    <?php if ($terakhir): ?>
      <div class="kartu">
        <div class="kecil muted tebal" style="text-transform:uppercase;letter-spacing:.08em">Pengembalian terakhir</div>
        <div class="item-buku mt2">
          <?= sampul($terakhir, 'sedang') ?>
          <div class="grow">
            <h3 style="font-size:20px"><?= e($terakhir['judul']) ?></h3>
            <p class="muted m0"><?= e($terakhir['nama']) ?> · <?= e($terakhir['kode_anggota']) ?></p>
            <p class="kecil m0 mt2">Dipinjam <?= tgl($terakhir['tgl_pinjam']) ?> · jatuh tempo <?= tgl($terakhir['jatuh_tempo']) ?> · kembali <?= tgl($terakhir['tgl_kembali']) ?></p>
            <?php if ($terakhir['denda'] && !$terakhir['denda_lunas']): ?>
              <div class="pesan error mt" style="margin-bottom:10px"><?= icon('koin') ?> <span>Terlambat <?= hari_telat($terakhir['jatuh_tempo'], $terakhir['tgl_kembali']) ?> hari, denda <b><?= rupiah($terakhir['denda']) ?></b></span></div>
              <form method="post" action="<?= url('sirkulasi.aksi') ?>"><?= csrf_field() ?><input type="hidden" name="aksi" value="bayar"><input type="hidden" name="id[]" value="<?= $terakhir['id'] ?>"><button class="btn hijau"><?= icon('koin', 17) ?> Denda dibayar sekarang</button></form>
            <?php elseif ($terakhir['denda']): ?><div class="mt2"><span class="chip hijau">Denda <?= rupiah($terakhir['denda']) ?> lunas</span></div>
            <?php else: ?><div class="mt2"><span class="chip hijau">Tepat waktu, tanpa denda</span></div><?php endif; ?>
          </div>
        </div>
      </div>
    <?php else: ?>
      <div class="kartu kosong" style="padding:60px 20px"><div style="color:var(--biru)"><?= icon('kembali2', 54) ?></div><h3 style="margin:12px 0 6px">Pindai buku yang dikembalikan</h3><p class="m0">Denda keterlambatan dihitung otomatis <?= rupiah($s['denda_per_hari']) ?> per hari.</p></div>
    <?php endif; ?>
  </div>
</div>
<?php endif; ?>
<?php require __DIR__ . '/../../includes/footer.php'; ?>
