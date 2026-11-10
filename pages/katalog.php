<?php
// Katalog online (OPAC): cari buku, filter kategori, lihat ketersediaan
$s = setting();
$cari = trim($_GET['q'] ?? '');
$kat = (int) ($_GET['kategori'] ?? 0);
$kategori = q('SELECT k.*, (SELECT COUNT(*) FROM buku b WHERE b.kategori_id = k.id) n FROM kategori k ORDER BY kode')->fetchAll();
$w = [];
$p = [];
if ($cari !== '') { $w[] = '(b.judul LIKE ? OR b.pengarang LIKE ? OR b.penerbit LIKE ? OR b.isbn LIKE ?)'; array_push($p, "%$cari%", "%$cari%", "%$cari%", "%$cari%"); }
if ($kat) { $w[] = 'b.kategori_id = ?'; $p[] = $kat; }
$hal = max(1, (int) ($_GET['hal'] ?? 1));
$per = 24;
$total = (int) q('SELECT COUNT(*) FROM buku b' . ($w ? ' WHERE ' . implode(' AND ', $w) : ''), $p)->fetchColumn();
$buku = q('SELECT b.*, k.warna, k.nama kategori,
             (SELECT COUNT(*) FROM eksemplar e WHERE e.buku_id = b.id AND e.status = "tersedia") tersedia
           FROM buku b LEFT JOIN kategori k ON k.id = b.kategori_id' . ($w ? ' WHERE ' . implode(' AND ', $w) : '') .
           ' ORDER BY ' . ($cari !== '' ? 'b.judul LIKE ' . db()->quote($cari . '%') . ' DESC, ' : '') . 'b.judul LIMIT ' . $per . ' OFFSET ' . (($hal - 1) * $per), $p)->fetchAll();
$populer = (!$cari && !$kat) ? q('SELECT b.*, k.warna, COUNT(p.id) n FROM peminjaman p JOIN eksemplar e ON e.id = p.eksemplar_id JOIN buku b ON b.id = e.buku_id
                                 LEFT JOIN kategori k ON k.id = b.kategori_id WHERE p.tgl_pinjam >= CURDATE() - INTERVAL 90 DAY GROUP BY b.id ORDER BY n DESC LIMIT 6')->fetchAll() : [];
$jumlah = q('SELECT (SELECT COUNT(*) FROM buku) judul, (SELECT COUNT(*) FROM eksemplar WHERE status <> "hilang") eks, (SELECT COUNT(*) FROM anggota WHERE aktif = 1) anggota')->fetch();
$tautan = fn(array $x) => url('katalog', array_filter(['q' => $cari, 'kategori' => $kat ?: null] + $x, fn($v) => $v !== null && $v !== '' && $v !== 0));
$title = 'Katalog';
require __DIR__ . '/../includes/pub_header.php';
?>
<section class="hero">
  <div class="wadah">
    <h1>Mau baca apa <em>hari ini?</em></h1>
    <p><?= number_format($jumlah['judul'], 0, ',', '.') ?> judul dan <?= number_format($jumlah['eks'], 0, ',', '.') ?> buku siap dipinjam di <?= e($s['nama_perpus']) ?>. Cari judul, pengarang, atau ISBN, lalu catat nomor raknya.</p>
    <form class="cari-besar" method="get">
      <input type="hidden" name="page" value="katalog">
      <input name="q" value="<?= e($cari) ?>" placeholder="Cari judul, pengarang, penerbit, ISBN…" aria-label="Kata kunci">
      <select name="kategori" aria-label="Kategori"><option value="">Semua kategori</option><?php foreach ($kategori as $k): ?><option value="<?= $k['id'] ?>" <?= $kat === (int) $k['id'] ? 'selected' : '' ?>><?= e($k['nama']) ?></option><?php endforeach; ?></select>
      <button class="btn"><?= icon('cari', 18) ?> Cari</button>
    </form>
  </div>
  <div class="rak-hias" aria-hidden="true">
    <?php foreach ([[110, '#ffd166'], [150, '#8a9bff'], [90, '#ffffff'], [130, '#ff9f43'], [170, '#23b37a'], [100, '#ffd166'], [140, '#e85d9a']] as [$h, $c]): ?><span style="height:<?= $h ?>px;background:<?= $c ?>"></span><?php endforeach; ?>
  </div>
</section>

<div class="wadah" style="margin-top:28px">
  <?php if ($populer): ?>
    <h2 style="font-size:22px;margin-bottom:14px">Paling sering dipinjam</h2>
    <div class="rak" style="margin-bottom:34px">
      <?php foreach ($populer as $b): ?>
        <a class="buku-kartu" href="<?= url('detail', ['id' => $b['id']]) ?>"><?= sampul($b) ?><span class="judul-b"><?= e($b['judul']) ?></span><span class="meta"><?= e($b['pengarang']) ?></span></a>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>

  <div class="baris antara" style="margin-bottom:14px">
    <h2 style="font-size:22px"><?= $cari !== '' ? 'Hasil pencarian "' . e($cari) . '"' : ($kat ? e(array_column($kategori, 'nama', 'id')[$kat] ?? 'Kategori') : 'Semua koleksi') ?> <span class="muted" style="font:500 15px var(--isi)">(<?= $total ?> judul)</span></h2>
  </div>
  <div class="kat-pil" style="margin-bottom:22px">
    <a href="<?= url('katalog', $cari ? ['q' => $cari] : []) ?>" class="<?= !$kat ? 'aktif' : '' ?>">Semua</a>
    <?php foreach ($kategori as $k): if (!$k['n']) continue; ?><a href="<?= $tautan(['kategori' => $k['id'], 'hal' => null]) ?>" class="<?= $kat === (int) $k['id'] ? 'aktif' : '' ?>"><?= e($k['nama']) ?></a><?php endforeach; ?>
  </div>
  <div class="rak">
    <?php foreach ($buku as $b): ?>
      <a class="buku-kartu" href="<?= url('detail', ['id' => $b['id']]) ?>">
        <?= sampul($b) ?>
        <span class="judul-b"><?= e($b['judul']) ?></span>
        <span class="meta"><?= e($b['pengarang']) ?></span>
        <span><?= $b['tersedia'] ? '<span class="chip hijau">' . (int) $b['tersedia'] . ' tersedia</span>' : '<span class="chip kuning">Sedang dipinjam</span>' ?></span>
      </a>
    <?php endforeach; ?>
  </div>
  <?php if (!$buku): ?><div class="kartu kosong">Buku tidak ditemukan. Coba kata kunci lain, atau tanyakan ke petugas perpustakaan.</div><?php endif; ?>
  <?php if ($total > $per): ?>
    <div class="baris" style="justify-content:center;margin-top:26px">
      <?php if ($hal > 1): ?><a class="btn putih kecil" href="<?= $tautan(['hal' => $hal - 1]) ?>"><?= icon('kiri', 15) ?> Sebelumnya</a><?php endif; ?>
      <span class="muted kecil">Halaman <?= $hal ?> dari <?= (int) ceil($total / $per) ?></span>
      <?php if ($hal * $per < $total): ?><a class="btn putih kecil" href="<?= $tautan(['hal' => $hal + 1]) ?>">Berikutnya <?= icon('kanan', 15) ?></a><?php endif; ?>
    </div>
  <?php endif; ?>
</div>
<?php require __DIR__ . '/../includes/pub_footer.php'; ?>
