<?php
$id = (int) ($_GET['id'] ?? 0);
$b = $id ? q('SELECT * FROM buku WHERE id = ?', [$id])->fetch() : null;
if ($id && !$b) { flash('Buku tidak ditemukan.', 'error'); redirect('buku'); }
$b = $_SESSION['form_buku'] ?? $b ?: ['judul' => '', 'pengarang' => '', 'penerbit' => '', 'tahun' => date('Y'), 'isbn' => '', 'kategori_id' => '', 'rak' => '', 'halaman' => '', 'sinopsis' => '', 'sampul' => null];
$err = $_SESSION['form_err'] ?? [];
unset($_SESSION['form_buku'], $_SESSION['form_err']);
$kategori = q('SELECT * FROM kategori ORDER BY kode')->fetchAll();
$G = fn($k) => isset($err[$k]) ? '<span class="galat">' . e($err[$k]) . '</span>' : '';
$title = $id ? 'Ubah buku' : 'Tambah buku';
$kembali = [$id ? url('buku.lihat', ['id' => $id]) : url('buku'), $id ? 'Detail buku' : 'Koleksi buku'];
require __DIR__ . '/../../includes/header.php';
?>
<form method="post" action="<?= url('buku.aksi') ?>" enctype="multipart/form-data" class="grid g21">
  <?= csrf_field() ?><input type="hidden" name="aksi" value="simpan"><input type="hidden" name="id" value="<?= $id ?>">
  <div class="kartu">
    <label class="f"><span>Judul buku</span><input name="judul" value="<?= e($b['judul']) ?>" required maxlength="200"><?= $G('judul') ?></label>
    <div class="grid g2">
      <label class="f"><span>Pengarang</span><input name="pengarang" value="<?= e($b['pengarang']) ?>" maxlength="150"></label>
      <label class="f"><span>Penerbit</span><input name="penerbit" value="<?= e($b['penerbit']) ?>" maxlength="100"></label>
    </div>
    <div class="grid g3">
      <label class="f"><span>Tahun terbit</span><input name="tahun" value="<?= e($b['tahun']) ?>" inputmode="numeric" maxlength="4"><?= $G('tahun') ?></label>
      <label class="f"><span>ISBN</span><input name="isbn" value="<?= e($b['isbn']) ?>" maxlength="20"><?= $G('isbn') ?></label>
      <label class="f"><span>Jumlah halaman</span><input name="halaman" value="<?= e($b['halaman']) ?>" inputmode="numeric"></label>
    </div>
    <div class="grid g2">
      <label class="f"><span>Kategori (DDC)</span><select name="kategori_id"><option value="">- pilih -</option><?php foreach ($kategori as $k): ?><option value="<?= $k['id'] ?>" <?= (string) $b['kategori_id'] === (string) $k['id'] ? 'selected' : '' ?>><?= e($k['kode'] . ' — ' . $k['nama']) ?></option><?php endforeach; ?></select><?= $G('kategori_id') ?></label>
      <label class="f"><span>Lokasi rak</span><input name="rak" value="<?= e($b['rak']) ?>" maxlength="20" placeholder="mis. 8-2"></label>
    </div>
    <label class="f"><span>Sinopsis (opsional)</span><textarea name="sinopsis" maxlength="2000"><?= e($b['sinopsis']) ?></textarea></label>
    <?php if (!$id): ?><label class="f"><span>Jumlah eksemplar</span><input name="jumlah" value="<?= e($_POST['jumlah'] ?? 1) ?>" inputmode="numeric" style="max-width:120px"><small>Kode barcode dibuat otomatis, mis. B0079-1, B0079-2.</small><?= $G('jumlah') ?></label>
      <label class="f"><span>Sumber</span><select name="sumber" style="max-width:240px"><option>Pembelian</option><option>BOS</option><option>Hibah alumni</option><option>Sumbangan</option></select></label><?php endif; ?>
    <button class="btn"><?= icon('centang', 16) ?> Simpan buku</button>
  </div>
  <div class="kartu" style="align-self:start">
    <h3>Sampul</h3>
    <div style="display:flex;justify-content:center;margin-bottom:14px"><?= sampul($b + ['judul' => $b['judul'] ?: 'Judul buku', 'pengarang' => $b['pengarang'] ?: 'Pengarang'], 'sedang') ?></div>
    <label class="f"><span>Unggah foto sampul (opsional)</span><input type="file" name="sampul" accept="image/jpeg,image/png,image/webp"><small>JPG/PNG/WebP maks 1 MB. Bila kosong, sampul berwarna dibuat otomatis.</small><?= $G('sampul') ?></label>
    <?php if (!empty($b['sampul'])): ?><label class="cek kecil"><input type="checkbox" name="hapus_sampul" value="1"> Hapus foto sampul</label><?php endif; ?>
  </div>
</form>
<?php require __DIR__ . '/../../includes/footer.php'; ?>
