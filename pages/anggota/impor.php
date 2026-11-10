<?php
require __DIR__ . '/fungsi.php';
if (isset($_GET['format'])) kirim_csv('format-impor-anggota.csv', [['nama', 'jenis', 'kelas', 'jk', 'tgl_lahir', 'no_hp'], ['Contoh Nama Siswa', 'siswa', 'X-1', 'L', '2010-03-17', '081234567890'], ['Contoh Nama Guru, S.Pd.', 'guru', '', 'P', '', '081298765432']]);
$galat = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $f = $_FILES['berkas'] ?? null;
    if (!$f || $f['error'] !== UPLOAD_ERR_OK || $f['size'] > 2_000_000 || !is_uploaded_file($f['tmp_name'])) { flash('Berkas CSV gagal diunggah (maks 2 MB).', 'error'); redirect('anggota.impor'); }
    $rows = baca_csv($f['tmp_name']);
    $head = array_map(fn($h) => strtolower(trim($h)), $rows[0] ?? []);
    if (!in_array('nama', $head, true)) { flash('Kolom "nama" wajib ada. Gunakan format dari tombol Unduh format.', 'error'); redirect('anggota.impor'); }
    $siap = [];
    foreach (array_slice($rows, 1) as $i => $r) {
        $in = [];
        foreach ($head as $k => $h) $in[$h] = $r[$k] ?? '';
        if (trim(implode('', $in)) === '') continue;
        [$d, $e] = validasi_anggota($in);
        if ($e) { $galat[] = 'Baris ' . ($i + 2) . ': ' . implode(' ', $e); continue; }
        $siap[] = $d;
    }
    if (!$galat && $siap) {
        db()->beginTransaction();
        foreach ($siap as $d) {
            $kol = array_keys($d);
            q('INSERT INTO anggota (kode, ' . implode(', ', $kol) . ', aktif, created_at) VALUES (?, ' . implode(',', array_fill(0, count($kol), '?')) . ', 1, NOW())', [kode_anggota_baru($d['jenis']), ...array_values($d)]);
        }
        db()->commit();
        flash(count($siap) . ' anggota berhasil diimpor dan sudah mendapat nomor anggota.');
        redirect('anggota');
    }
    if (!$siap && !$galat) $galat[] = 'Berkas tidak berisi data.';
}
$title = 'Impor anggota dari CSV';
$kembali = [url('anggota'), 'Anggota'];
require __DIR__ . '/../../includes/header.php';
?>
<?php if ($galat): ?><div class="pesan error"><?= icon('awas') ?> <span>Impor dibatalkan, tidak ada data yang disimpan:<br><?= implode('<br>', array_map('e', array_slice($galat, 0, 15))) ?></span></div><?php endif; ?>
<div class="grid g2">
  <form method="post" enctype="multipart/form-data" class="kartu" style="align-self:start">
    <?= csrf_field() ?>
    <h3>Unggah berkas CSV</h3>
    <label class="f"><span>Berkas</span><input type="file" name="berkas" accept=".csv,text/csv" required></label>
    <button class="btn"><?= icon('unggah', 16) ?> Impor</button>
    <a class="btn putih" href="<?= url('anggota.impor', ['format' => 1]) ?>"><?= icon('unduh', 16) ?> Unduh format</a>
  </form>
  <div class="kartu">
    <h3>Ketentuan</h3>
    <ul class="kecil" style="padding-left:18px;margin:0">
      <li>Kolom: <b>nama, jenis</b> (siswa/guru), <b>kelas, jk</b> (L/P), <b>tgl_lahir</b> (2010-03-17), <b>no_hp</b>.</li>
      <li>Siswa wajib tanggal lahir, guru wajib nomor HP (untuk cek pinjaman mandiri).</li>
      <li>Nomor anggota dibuat otomatis. Bila ada baris salah, seluruh impor dibatalkan.</li>
    </ul>
  </div>
</div>
<?php require __DIR__ . '/../../includes/footer.php'; ?>
