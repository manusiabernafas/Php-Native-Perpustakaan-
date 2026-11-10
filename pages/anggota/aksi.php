<?php
if ($_SERVER['REQUEST_METHOD'] !== 'POST') redirect('anggota');
require __DIR__ . '/fungsi.php';
$id = (int) ($_POST['id'] ?? 0);
switch ($_POST['aksi'] ?? '') {
    case 'simpan':
        [$d, $e] = validasi_anggota($_POST, $id);
        if ($e) { $_SESSION['form_anggota'] = $d; $_SESSION['form_err'] = $e; flash('Periksa kembali isian yang ditandai.', 'error'); redirect('anggota.form', $id ? ['id' => $id] : []); }
        $kol = array_keys($d);
        if ($id) {
            q('UPDATE anggota SET ' . implode(', ', array_map(fn($k) => "$k = ?", $kol)) . ' WHERE id = ?', [...array_values($d), $id]);
            flash('Data anggota diperbarui.');
        } else {
            $kode = kode_anggota_baru($d['jenis']);
            q('INSERT INTO anggota (kode, ' . implode(', ', $kol) . ', aktif, created_at) VALUES (?, ' . implode(',', array_fill(0, count($kol), '?')) . ', 1, NOW())', [$kode, ...array_values($d)]);
            $id = (int) db()->lastInsertId();
            flash("Anggota ditambahkan dengan nomor $kode. Cetak kartunya agar bisa langsung meminjam.");
        }
        redirect('anggota.lihat', ['id' => $id]);
    case 'aktif':
        $a = q('SELECT aktif FROM anggota WHERE id = ?', [$id])->fetch();
        if ($a && $a['aktif'] && q('SELECT 1 FROM peminjaman WHERE anggota_id = ? AND tgl_kembali IS NULL', [$id])->fetchColumn()) {
            flash('Anggota masih meminjam buku. Selesaikan pengembalian sebelum menonaktifkan.', 'error');
        } elseif ($a) {
            q('UPDATE anggota SET aktif = 1 - aktif WHERE id = ?', [$id]);
            flash($a['aktif'] ? 'Anggota dinonaktifkan (mis. lulus / pindah).' : 'Anggota diaktifkan kembali.');
        }
        redirect('anggota.lihat', ['id' => $id]);
    case 'hapus':
        require_role('admin');
        if (q('SELECT 1 FROM peminjaman WHERE anggota_id = ?', [$id])->fetchColumn()) { flash('Anggota punya riwayat peminjaman. Nonaktifkan saja.', 'error'); redirect('anggota.lihat', ['id' => $id]); }
        q('DELETE FROM anggota WHERE id = ?', [$id]);
        flash('Anggota dihapus.');
        redirect('anggota');
}
flash('Aksi tidak dikenal.', 'error');
redirect('anggota');
