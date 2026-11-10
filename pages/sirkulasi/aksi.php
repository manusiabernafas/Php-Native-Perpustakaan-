<?php
if ($_SERVER['REQUEST_METHOD'] !== 'POST') redirect('sirkulasi');
$s = setting();
$aksi = $_POST['aksi'] ?? '';
$balik = in_array($_POST['kembali'] ?? '', ['pinjaman', 'denda', 'anggota.lihat'], true) ? $_POST['kembali'] : null;

/** Lempar pesan galat yang dibatalkan dalam transaksi. */
class Tolak extends Exception {}

try {
    switch ($aksi) {
        case 'pinjam':
            $aid = (int) ($_POST['anggota_id'] ?? 0);
            $kode = strtoupper(trim($_POST['kode'] ?? ''));
            db()->beginTransaction();
            // Kunci anggota & eksemplar: dua petugas yang memindai bersamaan tidak bisa meminjamkan buku yang sama
            $a = q('SELECT * FROM anggota WHERE id = ? FOR UPDATE', [$aid])->fetch();
            if (!$a) throw new Tolak('Anggota tidak ditemukan.');
            $e = q('SELECT e.*, b.judul FROM eksemplar e JOIN buku b ON b.id = e.buku_id WHERE e.kode = ? FOR UPDATE', [$kode])->fetch();
            if (!$e) throw new Tolak("Kode buku $kode tidak terdaftar.");
            if (!$a['aktif']) throw new Tolak('Keanggotaan tidak aktif.');
            if ($e['status'] !== 'tersedia') throw new Tolak("\"{$e['judul']}\" ($kode) berstatus " . STATUS_EKS[$e['status']][0] . ', tidak bisa dipinjam.');
            [$maks, $lama] = aturan($a['jenis']);
            $aktif = (int) q('SELECT COUNT(*) FROM peminjaman WHERE anggota_id = ? AND tgl_kembali IS NULL', [$aid])->fetchColumn();
            if ($aktif >= $maks) throw new Tolak("Batas pinjam {$a['jenis']} $maks buku sudah tercapai. Kembalikan buku dulu.");
            if (q('SELECT 1 FROM peminjaman WHERE anggota_id = ? AND tgl_kembali IS NULL AND jatuh_tempo < CURDATE()', [$aid])->fetchColumn()) {
                throw new Tolak('Anggota masih punya buku yang terlambat. Kembalikan dulu sebelum meminjam lagi.');
            }
            $d = denda_anggota($aid);
            if ($d['tercatat'] >= (int) $s['batas_denda']) throw new Tolak('Denda belum dibayar ' . rupiah($d['tercatat']) . ' melebihi batas ' . rupiah($s['batas_denda']) . '. Lunasi dulu.');
            q('INSERT INTO peminjaman (anggota_id, eksemplar_id, tgl_pinjam, jatuh_tempo, petugas_id) VALUES (?,?,NOW(),CURDATE() + INTERVAL ? DAY,?)', [$aid, $e['id'], $lama, user()['id']]);
            q("UPDATE eksemplar SET status = 'dipinjam' WHERE id = ?", [$e['id']]);
            db()->commit();
            flash("\"{$e['judul']}\" dipinjam sampai " . tgl(date('Y-m-d', strtotime("+$lama day"))) . '.');
            redirect('sirkulasi', ['anggota' => $a['kode']]);

        case 'kembali':
            $kode = strtoupper(trim($_POST['kode'] ?? ''));
            $kondisi = in_array($_POST['kondisi'] ?? '', ['baik', 'rusak', 'hilang'], true) ? $_POST['kondisi'] : 'baik';
            db()->beginTransaction();
            $e = q('SELECT e.*, b.judul FROM eksemplar e JOIN buku b ON b.id = e.buku_id WHERE e.kode = ? FOR UPDATE', [$kode])->fetch();
            if (!$e) throw new Tolak("Kode buku $kode tidak terdaftar.");
            $p = q('SELECT p.*, a.nama, a.kode kode_anggota FROM peminjaman p JOIN anggota a ON a.id = p.anggota_id WHERE p.eksemplar_id = ? AND p.tgl_kembali IS NULL FOR UPDATE', [$e['id']])->fetch();
            if (!$p) throw new Tolak("\"{$e['judul']}\" ($kode) tidak sedang dipinjam.");
            $denda = denda_hitung($p['jatuh_tempo']);
            q('UPDATE peminjaman SET tgl_kembali = NOW(), denda = ?, denda_lunas = ?, kondisi_kembali = ? WHERE id = ?', [$denda, $denda ? 0 : 1, $kondisi, $p['id']]);
            q('UPDATE eksemplar SET status = ? WHERE id = ?', [$kondisi === 'baik' ? 'tersedia' : $kondisi, $e['id']]);
            db()->commit();
            $_SESSION['kembali_terakhir'] = (int) $p['id'];
            flash("\"{$e['judul']}\" dikembalikan oleh {$p['nama']}" . ($denda ? ', terlambat ' . hari_telat($p['jatuh_tempo']) . ' hari, denda ' . rupiah($denda) . '.' : ' tepat waktu.'), $denda ? 'info' : 'ok');
            redirect('sirkulasi', ['tab' => 'kembali']);

        case 'perpanjang':
            $id = (int) ($_POST['id'] ?? 0);
            db()->beginTransaction();
            $p = q('SELECT p.*, a.jenis, a.kode kode_anggota FROM peminjaman p JOIN anggota a ON a.id = p.anggota_id WHERE p.id = ? FOR UPDATE', [$id])->fetch();
            if (!$p || $p['tgl_kembali']) throw new Tolak('Peminjaman tidak aktif.');
            if ($p['jatuh_tempo'] < date('Y-m-d')) throw new Tolak('Peminjaman yang sudah terlambat tidak bisa diperpanjang. Kembalikan dan bayar dendanya dulu.');
            if ((int) $p['perpanjang'] >= (int) $s['maks_perpanjang']) throw new Tolak('Batas perpanjangan sudah tercapai.');
            [, $lama] = aturan($p['jenis']);
            q('UPDATE peminjaman SET jatuh_tempo = jatuh_tempo + INTERVAL ? DAY, perpanjang = perpanjang + 1 WHERE id = ?', [$lama, $id]);
            db()->commit();
            flash("Diperpanjang $lama hari, jatuh tempo baru " . tgl(date('Y-m-d', strtotime($p['jatuh_tempo'] . " +$lama day"))) . '.');
            $balik ? redirect($balik) : redirect('sirkulasi', ['anggota' => $p['kode_anggota']]);

        case 'bayar':
            $ids = array_map('intval', (array) ($_POST['id'] ?? []));
            if (!$ids) throw new Tolak('Pilih denda yang dibayar.');
            $n = q('UPDATE peminjaman SET denda_lunas = 1 WHERE id IN (' . implode(',', $ids) . ') AND tgl_kembali IS NOT NULL AND denda > 0 AND denda_lunas = 0')->rowCount();
            $tot = (int) q('SELECT COALESCE(SUM(denda),0) FROM peminjaman WHERE id IN (' . implode(',', $ids) . ')')->fetchColumn();
            flash($n ? "Denda $n peminjaman (" . rupiah($tot) . ') dicatat lunas.' : 'Denda sudah lunas sebelumnya.', $n ? 'ok' : 'info');
            if (!empty($_POST['anggota'])) redirect('sirkulasi', ['anggota' => $_POST['anggota']]);
            $balik ? redirect($balik) : redirect('sirkulasi', ['tab' => 'kembali']);

        case 'hapus_denda':
            require_role('admin');
            q('UPDATE peminjaman SET denda = 0, denda_lunas = 1 WHERE id = ? AND tgl_kembali IS NOT NULL', [(int) $_POST['id']]);
            flash('Denda dihapuskan (dibebaskan).');
            redirect('denda');
    }
} catch (Tolak $t) {
    if (db()->inTransaction()) db()->rollBack();
    flash($t->getMessage(), 'error');
    if ($aksi === 'pinjam' && !empty($a)) redirect('sirkulasi', ['anggota' => $a['kode']]);
    if ($aksi === 'kembali') redirect('sirkulasi', ['tab' => 'kembali']);
    $balik ? redirect($balik) : redirect('sirkulasi');
}
flash('Aksi tidak dikenal.', 'error');
redirect('sirkulasi');
