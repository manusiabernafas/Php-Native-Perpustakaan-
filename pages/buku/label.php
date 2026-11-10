<?php
// Cetak label punggung/barcode: ?id=buku (semua eksemplar), ?baru=N (eksemplar N hari terakhir)
$s = setting();
if (!empty($_GET['id'])) {
    $eks = q('SELECT e.kode, b.judul, b.pengarang, k.kode kode_kat FROM eksemplar e JOIN buku b ON b.id = e.buku_id LEFT JOIN kategori k ON k.id = b.kategori_id
              WHERE e.buku_id = ? AND e.status <> "hilang" ORDER BY e.id', [(int) $_GET['id']])->fetchAll();
} else {
    $hari = max(1, min(365, (int) ($_GET['baru'] ?? 30)));
    $eks = q('SELECT e.kode, b.judul, b.pengarang, k.kode kode_kat FROM eksemplar e JOIN buku b ON b.id = e.buku_id LEFT JOIN kategori k ON k.id = b.kategori_id
              WHERE e.created_at >= CURDATE() - INTERVAL ? DAY AND e.status <> "hilang" ORDER BY e.id', [$hari])->fetchAll();
}
$np = fn($r) => trim(($r['kode_kat'] ?? '') . ' ' . mb_strtoupper(mb_substr(preg_replace('/^[^A-Za-z]*/', '', $r['pengarang']), 0, 3)) . ' ' . mb_strtolower(mb_substr($r['judul'], 0, 1)));
?>
<!DOCTYPE html>
<html lang="id"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0"><title>Label buku · <?= e($s['nama_perpus']) ?></title>
<link rel="stylesheet" href="assets/css/style.css"></head>
<body>
<div class="alat-cetak no-print"><a class="btn putih" href="<?= url('buku') ?>"><?= icon('kiri', 16) ?> Kembali</a><button class="btn" onclick="print()"><?= icon('cetak', 16) ?> Cetak <?= count($eks) ?> label</button><span class="kecil muted">Kertas A4 · tempel label di punggung / sampul belakang buku</span></div>
<div class="lembar">
  <div class="label-grid">
    <?php foreach ($eks as $r): ?>
      <div class="label">
        <div class="kecil" style="font-size:7pt"><?= e($s['nama_perpus']) ?></div>
        <div class="np"><?= e($np($r)) ?></div>
        <div style="font-size:7.5pt;white-space:nowrap;overflow:hidden;text-overflow:ellipsis"><?= e($r['judul']) ?></div>
        <?= barcode39($r['kode'], 40) ?>
        <div class="mono" style="font-size:8.5pt;font-weight:600"><?= e($r['kode']) ?></div>
      </div>
    <?php endforeach; ?>
  </div>
  <?php if (!$eks): ?><p class="kosong">Tidak ada eksemplar untuk dicetak.</p><?php endif; ?>
</div>
</body></html>
