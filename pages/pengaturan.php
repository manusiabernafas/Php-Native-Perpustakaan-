<?php
require_role('admin');
$s = setting();
$err = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $aksi = $_POST['aksi'] ?? '';
    if ($aksi === 'umum') {
        $d = [];
        foreach (['nama_perpus' => 120, 'nama_sekolah' => 120, 'alamat' => 200, 'telepon' => 30, 'jam_buka' => 120, 'kepala_perpus' => 100] as $k => $m) $d[$k] = mb_substr(trim($_POST[$k] ?? ''), 0, $m);
        foreach (['maks_siswa' => [1, 20], 'lama_siswa' => [1, 60], 'maks_guru' => [1, 30], 'lama_guru' => [1, 90], 'denda_per_hari' => [0, 100000], 'batas_denda' => [0, 10000000], 'maks_perpanjang' => [0, 5]] as $k => [$min, $max]) {
            $v = trim($_POST[$k] ?? '');
            if (!ctype_digit($v) || (int) $v < $min || (int) $v > $max) $err[$k] = "Isi angka {$min}–{$max}.";
            $d[$k] = (int) $v;
        }
        if (mb_strlen($d['nama_perpus']) < 3) $err['nama_perpus'] = 'Isi nama perpustakaan.';
        if (!$err) {
            q('UPDATE pengaturan SET ' . implode(', ', array_map(fn($k) => "$k = ?", array_keys($d))) . ' WHERE id = 1', array_values($d));
            flash('Pengaturan disimpan.');
            redirect('pengaturan');
        }
        $s = array_merge($s, $d);
    } elseif ($aksi === 'kategori') {
        $kode = preg_replace('/[^0-9A-Za-z.]/', '', (string) ($_POST['kode'] ?? ''));
        $nama = mb_substr(trim($_POST['nama'] ?? ''), 0, 60);
        $id = (int) ($_POST['id'] ?? 0);
        $warna = in_array($_POST['warna'] ?? '', ['biru', 'kuning', 'ungu', 'hijau', 'merah', 'teal', 'oranye', 'pink', 'coklat'], true) ? $_POST['warna'] : 'biru';
        if ($kode === '' || mb_strlen($nama) < 3) flash('Isi kode dan nama kategori.', 'error');
        elseif (q('SELECT 1 FROM kategori WHERE kode = ? AND id <> ?', [$kode, $id])->fetchColumn()) flash("Kode $kode sudah dipakai.", 'error');
        elseif ($id) { q('UPDATE kategori SET kode = ?, nama = ?, warna = ? WHERE id = ?', [$kode, $nama, $warna, $id]); flash('Kategori diperbarui.'); }
        else { q('INSERT INTO kategori (kode, nama, warna) VALUES (?,?,?)', [$kode, $nama, $warna]); flash('Kategori ditambahkan.'); }
        redirect('pengaturan', ['tab' => 'kategori']);
    } elseif ($aksi === 'pengguna') {
        $id = (int) ($_POST['id'] ?? 0);
        $nama = mb_substr(trim($_POST['nama'] ?? ''), 0, 100);
        $un = strtolower(trim($_POST['username'] ?? ''));
        $role = ($_POST['role'] ?? '') === 'admin' ? 'admin' : 'petugas';
        $pw = (string) ($_POST['password'] ?? '');
        if (mb_strlen($nama) < 3 || !preg_match('/^[a-z0-9._]{3,40}$/', $un)) flash('Isi nama dan username (3-40 huruf kecil/angka).', 'error');
        elseif (q('SELECT 1 FROM pengguna WHERE username = ? AND id <> ?', [$un, $id])->fetchColumn()) flash('Username sudah dipakai.', 'error');
        elseif ((!$id || $pw !== '') && strlen($pw) < 8) flash('Kata sandi minimal 8 karakter.', 'error');
        elseif ($id === (int) user()['id'] && $role !== 'admin') flash('Anda tidak bisa menurunkan peran sendiri.', 'error');
        else {
            if ($id) {
                q('UPDATE pengguna SET nama = ?, username = ?, role = ? WHERE id = ?', [$nama, $un, $role, $id]);
                if ($pw !== '') q('UPDATE pengguna SET password = ? WHERE id = ?', [password_hash($pw, PASSWORD_DEFAULT), $id]);
            } else {
                q('INSERT INTO pengguna (nama, username, password, role, aktif, created_at) VALUES (?,?,?,?,1,NOW())', [$nama, $un, password_hash($pw, PASSWORD_DEFAULT), $role]);
            }
            flash('Pengguna disimpan.');
        }
        redirect('pengaturan', ['tab' => 'pengguna']);
    } elseif ($aksi === 'aktif_pengguna') {
        $id = (int) $_POST['id'];
        if ($id === (int) user()['id']) flash('Anda tidak bisa menonaktifkan akun sendiri.', 'error');
        else { q('UPDATE pengguna SET aktif = 1 - aktif WHERE id = ?', [$id]); flash('Status pengguna diperbarui.'); }
        redirect('pengaturan', ['tab' => 'pengguna']);
    }
}
$tab = in_array($_GET['tab'] ?? '', ['kategori', 'pengguna'], true) ? $_GET['tab'] : 'umum';
$G = fn($k) => isset($err[$k]) ? '<span class="galat">' . e($err[$k]) . '</span>' : '';
$title = 'Pengaturan';
require __DIR__ . '/../includes/header.php';
?>
<nav class="tab-nav"><a href="<?= url('pengaturan') ?>" class="<?= $tab === 'umum' ? 'aktif' : '' ?>">Perpustakaan & aturan</a><a href="<?= url('pengaturan', ['tab' => 'kategori']) ?>" class="<?= $tab === 'kategori' ? 'aktif' : '' ?>">Kategori</a><a href="<?= url('pengaturan', ['tab' => 'pengguna']) ?>" class="<?= $tab === 'pengguna' ? 'aktif' : '' ?>">Petugas</a></nav>
<?php if ($tab === 'umum'): ?>
<form method="post" class="grid g2" style="align-items:start">
  <?= csrf_field() ?><input type="hidden" name="aksi" value="umum">
  <div class="kartu">
    <h3>Identitas</h3>
    <label class="f"><span>Nama perpustakaan</span><input name="nama_perpus" value="<?= e($s['nama_perpus']) ?>"><?= $G('nama_perpus') ?></label>
    <label class="f"><span>Nama sekolah</span><input name="nama_sekolah" value="<?= e($s['nama_sekolah']) ?>"></label>
    <label class="f"><span>Alamat</span><input name="alamat" value="<?= e($s['alamat']) ?>"></label>
    <div class="grid g2"><label class="f"><span>Telepon</span><input name="telepon" value="<?= e($s['telepon']) ?>"></label><label class="f"><span>Kepala perpustakaan</span><input name="kepala_perpus" value="<?= e($s['kepala_perpus']) ?>"></label></div>
    <label class="f"><span>Jam layanan</span><input name="jam_buka" value="<?= e($s['jam_buka']) ?>"><small>Tampil di katalog online.</small></label>
  </div>
  <div class="kartu">
    <h3>Aturan peminjaman</h3>
    <div class="grid g2">
      <label class="f"><span>Maks. buku siswa</span><input name="maks_siswa" value="<?= (int) $s['maks_siswa'] ?>" inputmode="numeric"><?= $G('maks_siswa') ?></label>
      <label class="f"><span>Lama pinjam siswa (hari)</span><input name="lama_siswa" value="<?= (int) $s['lama_siswa'] ?>" inputmode="numeric"><?= $G('lama_siswa') ?></label>
      <label class="f"><span>Maks. buku guru</span><input name="maks_guru" value="<?= (int) $s['maks_guru'] ?>" inputmode="numeric"><?= $G('maks_guru') ?></label>
      <label class="f"><span>Lama pinjam guru (hari)</span><input name="lama_guru" value="<?= (int) $s['lama_guru'] ?>" inputmode="numeric"><?= $G('lama_guru') ?></label>
      <label class="f"><span>Denda per hari (Rp)</span><input name="denda_per_hari" value="<?= (int) $s['denda_per_hari'] ?>" inputmode="numeric"><?= $G('denda_per_hari') ?></label>
      <label class="f"><span>Batas denda boleh pinjam (Rp)</span><input name="batas_denda" value="<?= (int) $s['batas_denda'] ?>" inputmode="numeric"><?= $G('batas_denda') ?><small>Denda belum dibayar di atas angka ini = tidak boleh meminjam.</small></label>
      <label class="f"><span>Maks. perpanjangan</span><input name="maks_perpanjang" value="<?= (int) $s['maks_perpanjang'] ?>" inputmode="numeric"><?= $G('maks_perpanjang') ?></label>
    </div>
    <button class="btn"><?= icon('centang', 16) ?> Simpan pengaturan</button>
  </div>
</form>
<?php elseif ($tab === 'kategori'): $kat = q('SELECT k.*, (SELECT COUNT(*) FROM buku b WHERE b.kategori_id = k.id) n FROM kategori k ORDER BY kode')->fetchAll(); ?>
<div class="kartu rata" style="max-width:860px">
  <div class="tabel-wrap"><table class="tabel"><tbody>
    <?php foreach (array_merge($kat, [null]) as $k): ?>
      <tr><td><form method="post" class="baris" style="flex-wrap:nowrap"><?= csrf_field() ?><input type="hidden" name="aksi" value="kategori"><input type="hidden" name="id" value="<?= (int) ($k['id'] ?? 0) ?>">
        <input class="input mono" name="kode" value="<?= e($k['kode'] ?? '') ?>" placeholder="Kode" style="width:90px" aria-label="Kode">
        <input class="input" name="nama" value="<?= e($k['nama'] ?? '') ?>" placeholder="Nama kategori baru" aria-label="Nama">
        <select class="input" name="warna" style="width:120px" aria-label="Warna sampul"><?php foreach (['biru', 'kuning', 'ungu', 'hijau', 'merah', 'teal', 'oranye', 'pink', 'coklat'] as $w): ?><option <?= ($k['warna'] ?? '') === $w ? 'selected' : '' ?>><?= $w ?></option><?php endforeach; ?></select>
        <button class="btn <?= $k ? 'putih' : '' ?> kecil"><?= $k ? 'Simpan' : 'Tambah' ?></button></form></td>
        <td class="kecil muted nowrap"><?= $k ? (int) $k['n'] . ' judul' : '' ?></td></tr>
    <?php endforeach; ?>
  </tbody></table></div>
</div>
<?php else: $pg = q('SELECT * FROM pengguna ORDER BY aktif DESC, role, nama')->fetchAll(); ?>
<div class="kartu rata" style="max-width:1000px">
  <div class="tabel-wrap"><table class="tabel"><tbody>
    <?php foreach (array_merge($pg, [null]) as $u): ?>
      <tr style="<?= $u && !$u['aktif'] ? 'opacity:.55' : '' ?>"><td><form method="post" class="baris" style="flex-wrap:nowrap"><?= csrf_field() ?><input type="hidden" name="aksi" value="pengguna"><input type="hidden" name="id" value="<?= (int) ($u['id'] ?? 0) ?>">
        <input class="input" name="nama" value="<?= e($u['nama'] ?? '') ?>" placeholder="Nama petugas baru" aria-label="Nama">
        <input class="input" name="username" value="<?= e($u['username'] ?? '') ?>" placeholder="username" style="width:140px" aria-label="Username" autocomplete="off">
        <select class="input" name="role" style="width:170px" aria-label="Peran"><option value="petugas">Petugas</option><option value="admin" <?= ($u['role'] ?? '') === 'admin' ? 'selected' : '' ?>>Kepala perpustakaan</option></select>
        <input class="input" name="password" type="password" placeholder="<?= $u ? 'sandi baru (opsional)' : 'kata sandi' ?>" style="width:170px" aria-label="Kata sandi" autocomplete="new-password">
        <button class="btn <?= $u ? 'putih' : '' ?> kecil"><?= $u ? 'Simpan' : 'Tambah' ?></button></form></td>
        <td class="nowrap"><?php if ($u && (int) $u['id'] !== (int) user()['id']): ?><form method="post"><?= csrf_field() ?><input type="hidden" name="aksi" value="aktif_pengguna"><input type="hidden" name="id" value="<?= $u['id'] ?>"><button class="tautan kecil <?= $u['aktif'] ? 'merah' : '' ?>"><?= $u['aktif'] ? 'Nonaktifkan' : 'Aktifkan' ?></button></form><?php endif; ?></td></tr>
    <?php endforeach; ?>
  </tbody></table></div>
</div>
<?php endif; ?>
<?php require __DIR__ . '/../includes/footer.php'; ?>
