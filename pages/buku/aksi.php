<?php
if ($_SERVER['REQUEST_METHOD'] !== 'POST') redirect('buku');
require __DIR__ . '/fungsi.php';
$id = (int) ($_POST['id'] ?? 0);
$sumber = in_array($_POST['sumber'] ?? '', ['Pembelian', 'BOS', 'Hibah alumni', 'Sumbangan'], true) ? $_POST['sumber'] : 'Pembelian';

switch ($_POST['aksi'] ?? '') {
    case 'simpan':
        [$d, $e] = validasi_buku($_POST);
        $jumlah = (int) ($_POST['jumlah'] ?? 1);
        if (!$id && ($jumlah < 1 || $jumlah > 100)) $e['jumlah'] = 'Jumlah eksemplar 1-100.';
        // Sampul: cek isi berkas benar-benar gambar, nama diacak
        $f = $_FILES['sampul'] ?? null;
        $sampulBaru = null;
        if ($f && $f['error'] !== UPLOAD_ERR_NO_FILE) {
            $info = $f['error'] === UPLOAD_ERR_OK && is_uploaded_file($f['tmp_name']) ? @getimagesize($f['tmp_name']) : false;
            $ext = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'][$info['mime'] ?? ''] ?? null;
            if (!$info || !$ext) $e['sampul'] = 'Sampul harus gambar JPG, PNG, atau WebP.';
            elseif ($f['size'] > 1_048_576) $e['sampul'] = 'Ukuran sampul maksimal 1 MB.';
            else $sampulBaru = [$f['tmp_name'], date('Ymd') . '-' . bin2hex(random_bytes(6)) . '.' . $ext];
        }
        if ($e) {
            $_SESSION['form_buku'] = $d + ['sampul' => $id ? q('SELECT sampul FROM buku WHERE id = ?', [$id])->fetchColumn() : null];
            $_SESSION['form_err'] = $e;
            flash('Periksa kembali isian yang ditandai.', 'error');
            redirect('buku.form', $id ? ['id' => $id] : []);
        }
        $lama = $id ? q('SELECT sampul FROM buku WHERE id = ?', [$id])->fetchColumn() : null;
        if ($sampulBaru) {
            $dir = __DIR__ . '/../../uploads/sampul';
            if (!is_dir($dir)) mkdir($dir, 0775, true);
            if (!move_uploaded_file($sampulBaru[0], "$dir/{$sampulBaru[1]}")) { flash('Sampul gagal disimpan. Pastikan folder uploads bisa ditulis.', 'error'); redirect('buku.form', $id ? ['id' => $id] : []); }
            $d['sampul'] = $sampulBaru[1];
        } elseif (!empty($_POST['hapus_sampul'])) {
            $d['sampul'] = null;
        }
        if (array_key_exists('sampul', $d) && $lama && $lama !== $d['sampul']) @unlink(__DIR__ . '/../../uploads/sampul/' . basename($lama));
        $kol = array_keys($d);
        db()->beginTransaction();
        if ($id) {
            q('UPDATE buku SET ' . implode(', ', array_map(fn($k) => "$k = ?", $kol)) . ' WHERE id = ?', [...array_values($d), $id]);
            $pesan = 'Data buku diperbarui.';
        } else {
            q('INSERT INTO buku (' . implode(', ', $kol) . ', created_at) VALUES (' . implode(',', array_fill(0, count($kol), '?')) . ', NOW())', array_values($d));
            $id = (int) db()->lastInsertId();
            $kode = tambah_eksemplar($id, $jumlah, $sumber);
            $pesan = "Buku ditambahkan dengan $jumlah eksemplar (" . implode(', ', $kode) . '). Cetak labelnya lalu tempel di buku.';
        }
        db()->commit();
        flash($pesan);
        redirect('buku.lihat', ['id' => $id]);

    case 'tambah_eks':
        $n = (int) ($_POST['jumlah'] ?? 1);
        if ($n < 1 || $n > 100) { flash('Jumlah 1-100.', 'error'); redirect('buku.lihat', ['id' => $id]); }
        db()->beginTransaction();
        $kode = tambah_eksemplar($id, $n, $sumber);
        db()->commit();
        flash("$n eksemplar ditambahkan: " . implode(', ', $kode) . '.');
        redirect('buku.lihat', ['id' => $id]);

    case 'status_eks':
        $st = $_POST['status'] ?? '';
        if (!in_array($st, ['tersedia', 'rusak', 'hilang'], true)) { flash('Status tidak valid.', 'error'); redirect('buku.lihat', ['id' => $id]); }
        // Eksemplar yang sedang dipinjam diubah lewat pengembalian, bukan dari sini
        $n = q("UPDATE eksemplar SET status = ? WHERE id = ? AND buku_id = ? AND status <> 'dipinjam'", [$st, (int) $_POST['eks'], $id])->rowCount();
        flash($n ? 'Status eksemplar diperbarui.' : 'Eksemplar sedang dipinjam, proses lewat menu pengembalian.', $n ? 'ok' : 'error');
        redirect('buku.lihat', ['id' => $id]);

    case 'hapus_eks':
        $eid = (int) $_POST['eks'];
        if (q('SELECT 1 FROM peminjaman WHERE eksemplar_id = ?', [$eid])->fetchColumn()) { flash('Eksemplar punya riwayat peminjaman. Ubah statusnya menjadi hilang/rusak saja.', 'error'); redirect('buku.lihat', ['id' => $id]); }
        q('DELETE FROM eksemplar WHERE id = ? AND buku_id = ?', [$eid, $id]);
        flash('Eksemplar dihapus.');
        redirect('buku.lihat', ['id' => $id]);

    case 'hapus':
        require_role('admin');
        if (q('SELECT 1 FROM peminjaman p JOIN eksemplar e ON e.id = p.eksemplar_id WHERE e.buku_id = ?', [$id])->fetchColumn()) {
            flash('Buku ini punya riwayat peminjaman sehingga tidak bisa dihapus. Tandai eksemplarnya sebagai hilang/rusak.', 'error');
            redirect('buku.lihat', ['id' => $id]);
        }
        $sp = q('SELECT sampul FROM buku WHERE id = ?', [$id])->fetchColumn();
        if ($sp) @unlink(__DIR__ . '/../../uploads/sampul/' . basename($sp));
        q('DELETE FROM buku WHERE id = ?', [$id]);
        flash('Buku dihapus.');
        redirect('buku');
}
flash('Aksi tidak dikenal.', 'error');
redirect('buku');
