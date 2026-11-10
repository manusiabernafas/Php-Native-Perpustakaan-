<?php
$KEP = ['Membaca', 'Meminjam buku', 'Mengerjakan tugas', 'Mencari referensi', 'Diskusi kelompok', 'Kunjungan tamu'];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $kode = trim($_POST['kode'] ?? '');
    $kep = in_array($_POST['keperluan'] ?? '', $KEP, true) ? $_POST['keperluan'] : 'Membaca';
    if ($kode === '') { flash('Pindai kartu anggota atau tulis nama tamu.', 'error'); redirect('kunjungan'); }
    $a = q('SELECT * FROM anggota WHERE kode = ? AND aktif = 1', [strtoupper($kode)])->fetch();
    if ($a) {
        // Kartu yang terpindai dua kali dalam 30 menit dianggap satu kunjungan
        if (q('SELECT 1 FROM kunjungan WHERE anggota_id = ? AND waktu >= NOW() - INTERVAL 30 MINUTE', [$a['id']])->fetchColumn()) {
            flash("{$a['nama']} sudah tercatat berkunjung barusan.", 'info');
        } else {
            q('INSERT INTO kunjungan (anggota_id, keperluan, waktu) VALUES (?,?,NOW())', [$a['id'], $kep]);
            flash("Selamat datang, {$a['nama']}!");
        }
    } elseif (preg_match('/^[SG]\d{4,}$/i', $kode)) {
        flash("Nomor anggota $kode tidak ditemukan atau tidak aktif.", 'error');
    } else {
        q('INSERT INTO kunjungan (nama_tamu, keperluan, waktu) VALUES (?,?,NOW())', [mb_substr($kode, 0, 100), $kep]);
        flash('Tamu "' . mb_substr($kode, 0, 100) . '" dicatat.');
    }
    redirect('kunjungan');
}
$tgl = preg_match('/^\d{4}-\d{2}-\d{2}$/', $_GET['tgl'] ?? '') ? $_GET['tgl'] : date('Y-m-d');
$data = q('SELECT k.*, a.nama, a.kelas, a.kode FROM kunjungan k LEFT JOIN anggota a ON a.id = k.anggota_id WHERE DATE(k.waktu) = ? ORDER BY k.waktu DESC', [$tgl])->fetchAll();
$rek = q('SELECT SUM(DATE(waktu) = CURDATE()) hari, SUM(YEARWEEK(waktu, 1) = YEARWEEK(CURDATE(), 1)) minggu, SUM(DATE_FORMAT(waktu, "%Y-%m") = DATE_FORMAT(CURDATE(), "%Y-%m")) bulan FROM kunjungan WHERE waktu >= CURDATE() - INTERVAL 40 DAY')->fetch();
$perJam = array_column(q('SELECT HOUR(waktu) j, COUNT(*) n FROM kunjungan WHERE DATE(waktu) = ? GROUP BY j', [$tgl])->fetchAll(), 'n', 'j');
$maks = max(1, ...array_values($perJam ?: [0]));
$title = 'Buku tamu';
$sub = 'Catat setiap pengunjung dengan memindai kartu anggota';
require __DIR__ . '/../includes/header.php';
?>
<div class="grid g3">
  <div class="stat biru"><span class="ik"><?= icon('pintu', 22) ?></span><div><div class="l">Hari ini</div><div class="v"><?= (int) $rek['hari'] ?></div></div></div>
  <div class="stat kuning"><span class="ik"><?= icon('kalender', 22) ?></span><div><div class="l">Minggu ini</div><div class="v"><?= (int) $rek['minggu'] ?></div></div></div>
  <div class="stat hijau"><span class="ik"><?= icon('grafik', 22) ?></span><div><div class="l">Bulan ini</div><div class="v"><?= (int) $rek['bulan'] ?></div></div></div>
</div>
<div class="grid g12 mt">
  <div class="tumpuk" style="align-content:start">
    <form method="post" class="kartu pindai-box">
      <?= csrf_field() ?>
      <label class="f"><span>Pindai kartu anggota / tulis nama tamu</span><input class="input besar" name="kode" autocomplete="off" required data-pindai placeholder="S260001 atau nama tamu"></label>
      <label class="f"><span>Keperluan</span><select name="keperluan"><?php foreach ($KEP as $k): ?><option><?= $k ?></option><?php endforeach; ?></select></label>
      <button class="btn blok"><?= icon('centang', 17) ?> Catat kunjungan</button>
    </form>
    <div class="kartu">
      <h3>Per jam (<?= tgl($tgl, false) ?>)</h3>
      <div class="batang" style="height:120px">
        <?php for ($j = 7; $j <= 15; $j++): $n = (int) ($perJam[$j] ?? 0); ?><div class="kol"><span class="v"><?= $n ?: '' ?></span><span class="isi" style="height:<?= max(2, $n / $maks * 100) ?>%"></span><span class="ket"><?= $j ?></span></div><?php endfor; ?>
      </div>
    </div>
  </div>
  <div class="kartu rata">
    <form class="kartu-kepala" data-auto><h3>Pengunjung <?= $tgl === date('Y-m-d') ? 'hari ini' : tgl($tgl) ?> (<?= count($data) ?>)</h3>
      <span class="baris"><input type="hidden" name="page" value="kunjungan"><input class="input" type="date" name="tgl" value="<?= e($tgl) ?>" onchange="this.form.submit()" style="width:auto;min-height:38px" aria-label="Tanggal"></span></form>
    <div class="tabel-wrap"><table class="tabel"><tbody>
      <?php foreach ($data as $k): ?><tr><td class="mono kecil" style="width:60px"><?= substr($k['waktu'], 11, 5) ?></td><td><b><?= e($k['nama'] ?? $k['nama_tamu']) ?></b> <span class="kecil muted"><?= $k['anggota_id'] ? e($k['kelas']) : 'tamu' ?></span></td><td><span class="chip biru"><?= e($k['keperluan']) ?></span></td></tr><?php endforeach; ?>
    </tbody></table><?php if (!$data): ?><div class="kosong">Belum ada pengunjung.</div><?php endif; ?></div>
  </div>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
