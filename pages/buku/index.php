<?php
$kategori = q('SELECT * FROM kategori ORDER BY kode')->fetchAll();
$cari = trim($_GET['q'] ?? '');
$kat = (int) ($_GET['kategori'] ?? 0);
$w = [];
$p = [];
if ($cari !== '') { $w[] = '(b.judul LIKE ? OR b.pengarang LIKE ? OR b.isbn LIKE ? OR b.id IN (SELECT buku_id FROM eksemplar WHERE kode LIKE ?))'; array_push($p, "%$cari%", "%$cari%", "%$cari%", "%$cari%"); }
if ($kat) { $w[] = 'b.kategori_id = ?'; $p[] = $kat; }
$data = q('SELECT b.*, k.nama kategori, k.warna,
             (SELECT COUNT(*) FROM eksemplar e WHERE e.buku_id = b.id AND e.status <> "hilang") eks,
             (SELECT COUNT(*) FROM eksemplar e WHERE e.buku_id = b.id AND e.status = "tersedia") tersedia
           FROM buku b LEFT JOIN kategori k ON k.id = b.kategori_id' . ($w ? ' WHERE ' . implode(' AND ', $w) : '') . ' ORDER BY b.judul LIMIT 500', $p)->fetchAll();
$title = 'Koleksi buku';
$sub = count($data) . ' judul ditampilkan';
$actions = '<a class="btn putih" href="' . url('buku.impor') . '">' . icon('unggah', 16) . ' Impor CSV</a><a class="btn putih" target="_blank" href="' . url('buku.label', ['baru' => 30]) . '">' . icon('label', 16) . ' Label 30 hari terakhir</a><a class="btn" href="' . url('buku.form') . '">' . icon('plus', 16) . ' Tambah buku</a>';
require __DIR__ . '/../../includes/header.php';
?>
<div class="kartu rata">
  <form class="kartu-kepala filter" data-auto>
    <input type="hidden" name="page" value="buku">
    <input class="input" name="q" value="<?= e($cari) ?>" placeholder="Cari judul, pengarang, ISBN, kode buku" style="min-width:260px">
    <select class="input" name="kategori"><option value="">Semua kategori</option><?php foreach ($kategori as $k): ?><option value="<?= $k['id'] ?>" <?= $kat === (int) $k['id'] ? 'selected' : '' ?>><?= e($k['kode'] . ' ' . $k['nama']) ?></option><?php endforeach; ?></select>
    <button class="btn putih kecil"><?= icon('cari', 15) ?> Cari</button>
  </form>
  <div class="tabel-wrap"><table class="tabel">
    <thead><tr><th>Buku</th><th>Kategori</th><th>Rak</th><th class="tengah">Eksemplar</th><th class="tengah">Tersedia</th><th></th></tr></thead>
    <tbody>
    <?php foreach ($data as $b): ?>
      <tr>
        <td><div class="item-buku"><?= sampul($b) ?><div><a class="nama" href="<?= url('buku.lihat', ['id' => $b['id']]) ?>"><?= e($b['judul']) ?></a><div class="kecil muted"><?= e($b['pengarang']) ?> · <?= e($b['penerbit']) ?> <?= e($b['tahun']) ?></div></div></div></td>
        <td class="kecil"><?= e($b['kategori'] ?? '-') ?></td>
        <td class="mono"><?= e($b['rak']) ?></td>
        <td class="tengah"><?= (int) $b['eks'] ?></td>
        <td class="tengah"><span class="chip <?= $b['tersedia'] ? 'hijau' : 'kuning' ?>"><?= (int) $b['tersedia'] ?></span></td>
        <td class="kanan nowrap"><a class="btn putih kecil" href="<?= url('buku.lihat', ['id' => $b['id']]) ?>">Detail</a></td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table><?php if (!$data): ?><div class="kosong">Buku tidak ditemukan.</div><?php endif; ?></div>
</div>
<?php require __DIR__ . '/../../includes/footer.php'; ?>
