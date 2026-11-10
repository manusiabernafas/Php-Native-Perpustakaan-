<?php
require __DIR__ . '/fungsi.php';
if (isset($_GET['format'])) {
    kirim_csv('format-impor-buku.csv', [['judul', 'pengarang', 'penerbit', 'tahun', 'isbn', 'kategori', 'rak', 'halaman', 'jumlah'],
        ['Contoh Judul Buku', 'Nama Pengarang', 'Penerbit', '2023', '978-602-03-1234-5', '800', '8-1', '250', '2']]);
}
$galat = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $f = $_FILES['berkas'] ?? null;
    if (!$f || $f['error'] !== UPLOAD_ERR_OK || $f['size'] > 2_000_000 || !is_uploaded_file($f['tmp_name'])) { flash('Berkas CSV gagal diunggah (maks 2 MB).', 'error'); redirect('buku.impor'); }
    $rows = baca_csv($f['tmp_name']);
    $head = array_map(fn($h) => strtolower(trim($h)), $rows[0] ?? []);
    if (!in_array('judul', $head, true)) { flash('Kolom "judul" wajib ada. Gunakan format dari tombol Unduh format.', 'error'); redirect('buku.impor'); }
    $kat = array_column(q('SELECT id, kode FROM kategori')->fetchAll(), 'id', 'kode');
    $siap = [];
    foreach (array_slice($rows, 1) as $i => $r) {
        $in = [];
        foreach ($head as $k => $h) $in[$h] = $r[$k] ?? '';
        if (trim(implode('', $in)) === '') continue;
        $in['kategori_id'] = $kat[trim($in['kategori'] ?? '')] ?? null;
        [$d, $e] = validasi_buku($in);
        if (($in['kategori'] ?? '') !== '' && !$in['kategori_id']) $e['kategori'] = 'kode kategori ' . $in['kategori'] . ' tidak ada';
        $n = trim($in['jumlah'] ?? '1') === '' ? 1 : (int) $in['jumlah'];
        if ($n < 1 || $n > 100) $e['jumlah'] = 'jumlah 1-100';
        if ($e) { $galat[] = 'Baris ' . ($i + 2) . ': ' . implode(', ', $e); continue; }
        $siap[] = [$d, $n];
    }
    if (!$galat && $siap) {
        db()->beginTransaction();
        $eks = 0;
        foreach ($siap as [$d, $n]) {
            $kol = array_keys($d);
            q('INSERT INTO buku (' . implode(', ', $kol) . ', created_at) VALUES (' . implode(',', array_fill(0, count($kol), '?')) . ', NOW())', array_values($d));
            $eks += count(tambah_eksemplar((int) db()->lastInsertId(), $n, 'Pembelian'));
        }
        db()->commit();
        flash(count($siap) . " judul dan $eks eksemplar berhasil diimpor. Cetak labelnya lewat tombol Label 30 hari terakhir.");
        redirect('buku');
    }
    if (!$siap && !$galat) $galat[] = 'Berkas tidak berisi data.';
}
$kategori = q('SELECT * FROM kategori ORDER BY kode')->fetchAll();
$title = 'Impor buku dari CSV';
$kembali = [url('buku'), 'Koleksi buku'];
require __DIR__ . '/../../includes/header.php';
?>
<?php if ($galat): ?><div class="pesan error"><?= icon('awas') ?> <span>Impor dibatalkan, tidak ada data yang disimpan:<br><?= implode('<br>', array_map('e', array_slice($galat, 0, 15))) ?></span></div><?php endif; ?>
<div class="grid g2">
  <form method="post" enctype="multipart/form-data" class="kartu" style="align-self:start">
    <?= csrf_field() ?>
    <h3>Unggah berkas CSV</h3>
    <label class="f"><span>Berkas</span><input type="file" name="berkas" accept=".csv,text/csv" required></label>
    <button class="btn"><?= icon('unggah', 16) ?> Impor</button>
    <a class="btn putih" href="<?= url('buku.impor', ['format' => 1]) ?>"><?= icon('unduh', 16) ?> Unduh format</a>
  </form>
  <div class="kartu">
    <h3>Kode kategori</h3>
    <div class="daftar kecil"><?php foreach ($kategori as $k): ?><div><b class="mono" style="width:44px"><?= e($k['kode']) ?></b><span><?= e($k['nama']) ?></span></div><?php endforeach; ?></div>
    <p class="kecil muted m0 mt">Kolom wajib hanya <b>judul</b>. Isi <b>jumlah</b> untuk banyaknya eksemplar (default 1). Pemisah titik koma atau koma, keduanya bisa.</p>
  </div>
</div>
<?php require __DIR__ . '/../../includes/footer.php'; ?>
