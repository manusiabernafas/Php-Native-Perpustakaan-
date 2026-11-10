<?php
$id = (int) ($_GET['id'] ?? 0);
$b = q('SELECT b.*, k.nama kategori, k.kode kode_kat, k.warna FROM buku b LEFT JOIN kategori k ON k.id = b.kategori_id WHERE b.id = ?', [$id])->fetch();
if (!$b) { http_response_code(404); flash('Buku tidak ditemukan.', 'error'); redirect('katalog'); }
$eks = q('SELECT e.kode, e.status, (SELECT p.jatuh_tempo FROM peminjaman p WHERE p.eksemplar_id = e.id AND p.tgl_kembali IS NULL LIMIT 1) kembali
          FROM eksemplar e WHERE e.buku_id = ? AND e.status <> "hilang" ORDER BY e.kode', [$id])->fetchAll();
$tersedia = count(array_filter($eks, fn($x) => $x['status'] === 'tersedia'));
$kembaliTercepat = min(array_filter(array_column($eks, 'kembali')) ?: [null]);
$lain = q('SELECT b.*, k.warna FROM buku b LEFT JOIN kategori k ON k.id = b.kategori_id WHERE b.id <> ? AND (b.pengarang = ? OR b.kategori_id = ?)
           ORDER BY b.pengarang = ? DESC, RAND() LIMIT 6', [$id, $b['pengarang'], $b['kategori_id'], $b['pengarang']])->fetchAll();
$title = $b['judul'];
require __DIR__ . '/../includes/pub_header.php';
?>
<div class="wadah" style="margin-top:28px">
  <a class="kembali" href="javascript:history.back()"><?= icon('kiri', 15) ?> Kembali ke katalog</a>
  <div class="kartu mt2" style="display:flex;gap:30px;flex-wrap:wrap">
    <?= sampul($b, 'besar') ?>
    <div class="grow" style="min-width:260px">
      <span class="chip biru"><?= e($b['kategori'] ?? 'Umum') ?></span>
      <h1 style="font-size:30px;margin:10px 0 4px"><?= e($b['judul']) ?></h1>
      <p class="muted m0" style="font-size:16px"><?= e($b['pengarang']) ?></p>
      <div class="grid g3 mt">
        <div><div class="kecil muted">Penerbit</div><b><?= e($b['penerbit'] ?: '-') ?></b></div>
        <div><div class="kecil muted">Tahun</div><b><?= e($b['tahun'] ?: '-') ?></b></div>
        <div><div class="kecil muted">Halaman</div><b><?= $b['halaman'] ? (int) $b['halaman'] : '-' ?></b></div>
        <div><div class="kecil muted">ISBN</div><b><?= e($b['isbn'] ?: '-') ?></b></div>
        <div><div class="kecil muted">Nomor panggil</div><b><?= e(($b['kode_kat'] ?? '') . ' ' . mb_strtoupper(mb_substr(preg_replace('/^[^A-Za-z]*/', '', $b['pengarang']), 0, 3)) . ' ' . mb_strtolower(mb_substr($b['judul'], 0, 1))) ?></b></div>
        <div><div class="kecil muted">Lokasi rak</div><b>Rak <?= e($b['rak'] ?: '-') ?></b></div>
      </div>
      <div class="pesan <?= $tersedia ? 'ok' : 'info' ?> mt" style="margin-bottom:0">
        <?= icon($tersedia ? 'centang' : 'jam') ?>
        <span><?= $tersedia ? "<b>$tersedia buku tersedia</b> di rak " . e($b['rak']) . '. Ambil di rak lalu bawa ke meja petugas untuk dipinjam.' : 'Semua eksemplar sedang dipinjam' . ($kembaliTercepat ? ', paling cepat kembali sekitar <b>' . tgl($kembaliTercepat) . '</b>.' : '.') ?></span>
      </div>
      <?php if ($b['sinopsis']): ?><p style="margin-top:18px"><?= nl2br(e($b['sinopsis'])) ?></p><?php endif; ?>
    </div>
  </div>
  <?php if ($lain): ?>
    <h2 style="font-size:20px;margin:30px 0 14px">Buku serupa</h2>
    <div class="rak"><?php foreach ($lain as $x): ?><a class="buku-kartu" href="<?= url('detail', ['id' => $x['id']]) ?>"><?= sampul($x) ?><span class="judul-b"><?= e($x['judul']) ?></span><span class="meta"><?= e($x['pengarang']) ?></span></a><?php endforeach; ?></div>
  <?php endif; ?>
</div>
<?php require __DIR__ . '/../includes/pub_footer.php'; ?>
