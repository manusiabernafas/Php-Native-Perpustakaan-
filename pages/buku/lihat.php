<?php
$id = (int) ($_GET['id'] ?? 0);
$b = q('SELECT b.*, k.nama kategori, k.kode kode_kat, k.warna FROM buku b LEFT JOIN kategori k ON k.id = b.kategori_id WHERE b.id = ?', [$id])->fetch();
if (!$b) { flash('Buku tidak ditemukan.', 'error'); redirect('buku'); }
$eks = q('SELECT e.*, (SELECT COUNT(*) FROM peminjaman p WHERE p.eksemplar_id = e.id) dipinjam_n,
            (SELECT CONCAT(a.nama, "|", p.jatuh_tempo) FROM peminjaman p JOIN anggota a ON a.id = p.anggota_id WHERE p.eksemplar_id = e.id AND p.tgl_kembali IS NULL LIMIT 1) peminjam
          FROM eksemplar e WHERE e.buku_id = ? ORDER BY e.id', [$id])->fetchAll();
$riwayat = q('SELECT p.*, a.nama, a.kelas, e.kode FROM peminjaman p JOIN anggota a ON a.id = p.anggota_id JOIN eksemplar e ON e.id = p.eksemplar_id
              WHERE e.buku_id = ? ORDER BY p.tgl_pinjam DESC LIMIT 12', [$id])->fetchAll();
$total = (int) q('SELECT COUNT(*) FROM peminjaman p JOIN eksemplar e ON e.id = p.eksemplar_id WHERE e.buku_id = ?', [$id])->fetchColumn();
$title = $b['judul'];
$sub = e($b['pengarang']) . ' · ' . $total . '× dipinjam';
$kembali = [url('buku'), 'Koleksi buku'];
$actions = '<a class="btn putih" href="' . url('detail', ['id' => $id]) . '" target="_blank">' . icon('mata', 16) . ' Lihat di katalog</a><a class="btn putih" target="_blank" href="' . url('buku.label', ['id' => $id]) . '">' . icon('label', 16) . ' Cetak label</a><a class="btn" href="' . url('buku.form', ['id' => $id]) . '">' . icon('pena', 16) . ' Ubah</a>';
require __DIR__ . '/../../includes/header.php';
?>
<div class="grid g12">
  <div class="kartu" style="align-self:start">
    <div style="display:flex;justify-content:center"><?= sampul($b, 'sedang') ?></div>
    <div class="daftar mt kecil">
      <div><span class="grow muted">Kategori</span><b><?= e(($b['kode_kat'] ?? '') . ' ' . ($b['kategori'] ?? '-')) ?></b></div>
      <div><span class="grow muted">Penerbit</span><b><?= e($b['penerbit'] ?: '-') ?></b></div>
      <div><span class="grow muted">Tahun</span><b><?= e($b['tahun'] ?: '-') ?></b></div>
      <div><span class="grow muted">ISBN</span><b class="mono"><?= e($b['isbn'] ?: '-') ?></b></div>
      <div><span class="grow muted">Halaman</span><b><?= e($b['halaman'] ?: '-') ?></b></div>
      <div><span class="grow muted">Rak</span><b><?= e($b['rak'] ?: '-') ?></b></div>
    </div>
    <?php if (is_admin() && !$total): ?>
      <form method="post" action="<?= url('buku.aksi') ?>" data-yakin="Hapus buku ini beserta semua eksemplarnya?" class="mt"><?= csrf_field() ?><input type="hidden" name="aksi" value="hapus"><input type="hidden" name="id" value="<?= $id ?>"><button class="tautan merah kecil">Hapus buku</button></form>
    <?php endif; ?>
  </div>
  <div class="tumpuk" style="align-content:start">
    <div class="kartu rata">
      <div class="kartu-kepala"><h3>Eksemplar (<?= count($eks) ?>)</h3>
        <form method="post" action="<?= url('buku.aksi') ?>" class="baris" style="flex-wrap:nowrap"><?= csrf_field() ?><input type="hidden" name="aksi" value="tambah_eks"><input type="hidden" name="id" value="<?= $id ?>">
          <input class="input" name="jumlah" value="1" inputmode="numeric" style="width:70px;min-height:38px" aria-label="Jumlah eksemplar baru">
          <select class="input" name="sumber" style="width:auto;min-height:38px" aria-label="Sumber"><option>Pembelian</option><option>BOS</option><option>Hibah alumni</option><option>Sumbangan</option></select>
          <button class="btn kecil"><?= icon('plus', 15) ?> Tambah</button></form></div>
      <div class="tabel-wrap"><table class="tabel">
        <thead><tr><th>Kode</th><th>Barcode</th><th>Status</th><th>Sumber</th><th></th></tr></thead>
        <tbody>
        <?php foreach ($eks as $x): [$pnm, $pjt] = $x['peminjam'] ? explode('|', $x['peminjam']) : [null, null]; ?>
          <tr>
            <td class="mono tebal"><?= e($x['kode']) ?></td>
            <td style="width:170px"><?= barcode39($x['kode'], 30) ?></td>
            <td><?= chip(STATUS_EKS, $x['status']) ?><?php if ($pnm): ?><div class="kecil muted"><?= e($pnm) ?> · kembali <?= tgl($pjt, false) ?></div><?php endif; ?></td>
            <td class="kecil"><?= e($x['sumber']) ?></td>
            <td class="kanan nowrap">
              <?php if ($x['status'] !== 'dipinjam'): ?>
                <form method="post" action="<?= url('buku.aksi') ?>" style="display:inline"><?= csrf_field() ?><input type="hidden" name="aksi" value="status_eks"><input type="hidden" name="id" value="<?= $id ?>"><input type="hidden" name="eks" value="<?= $x['id'] ?>">
                  <select class="input" name="status" onchange="this.form.submit()" style="width:auto;min-height:34px;padding:4px 10px" aria-label="Ubah status <?= e($x['kode']) ?>"><?php foreach (['tersedia', 'rusak', 'hilang'] as $st): ?><option value="<?= $st ?>" <?= $x['status'] === $st ? 'selected' : '' ?>><?= STATUS_EKS[$st][0] ?></option><?php endforeach; ?></select></form>
                <?php if (!$x['dipinjam_n']): ?><form method="post" action="<?= url('buku.aksi') ?>" style="display:inline" data-yakin="Hapus eksemplar <?= e($x['kode']) ?>?"><?= csrf_field() ?><input type="hidden" name="aksi" value="hapus_eks"><input type="hidden" name="id" value="<?= $id ?>"><input type="hidden" name="eks" value="<?= $x['id'] ?>"><button class="tautan merah" title="Hapus"><?= icon('sampah', 16) ?></button></form><?php endif; ?>
              <?php endif; ?>
            </td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table></div>
    </div>
    <div class="kartu rata">
      <div class="kartu-kepala"><h3>Riwayat peminjaman</h3></div>
      <div class="tabel-wrap"><table class="tabel"><tbody>
        <?php foreach ($riwayat as $r): ?><tr><td><b><?= e($r['nama']) ?></b> <span class="kecil muted"><?= e($r['kelas']) ?></span></td><td class="mono kecil"><?= e($r['kode']) ?></td><td class="kecil nowrap"><?= tgl($r['tgl_pinjam'], false) ?></td><td class="kanan"><?= $r['tgl_kembali'] ? '<span class="chip abu">kembali ' . tgl($r['tgl_kembali'], false) . '</span>' : '<span class="chip kuning">dipinjam</span>' ?></td></tr><?php endforeach; ?>
      </tbody></table><?php if (!$riwayat): ?><div class="kosong">Belum pernah dipinjam.</div><?php endif; ?></div>
    </div>
  </div>
</div>
<?php require __DIR__ . '/../../includes/footer.php'; ?>
