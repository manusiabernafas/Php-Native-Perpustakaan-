<?php
/** Validasi data buku dari form / CSV. @return array [data, galat] */
function validasi_buku(array $in): array
{
    $d = [
        'judul' => mb_substr(trim((string) ($in['judul'] ?? '')), 0, 200),
        'pengarang' => mb_substr(trim((string) ($in['pengarang'] ?? '')), 0, 150),
        'penerbit' => mb_substr(trim((string) ($in['penerbit'] ?? '')), 0, 100),
        'tahun' => trim((string) ($in['tahun'] ?? '')),
        'isbn' => preg_replace('/[^0-9Xx-]/', '', (string) ($in['isbn'] ?? '')),
        'kategori_id' => (int) ($in['kategori_id'] ?? 0) ?: null,
        'rak' => mb_substr(trim((string) ($in['rak'] ?? '')), 0, 20),
        'halaman' => trim((string) ($in['halaman'] ?? '')),
        'sinopsis' => mb_substr(trim((string) ($in['sinopsis'] ?? '')), 0, 2000),
    ];
    $e = [];
    if (mb_strlen($d['judul']) < 2) $e['judul'] = 'Isi judul buku.';
    if ($d['tahun'] !== '' && (!ctype_digit($d['tahun']) || (int) $d['tahun'] < 1800 || (int) $d['tahun'] > (int) date('Y') + 1)) $e['tahun'] = 'Tahun tidak valid.';
    if ($d['isbn'] !== '' && !in_array(strlen(str_replace('-', '', $d['isbn'])), [10, 13], true)) $e['isbn'] = 'ISBN harus 10 atau 13 digit.';
    if ($d['halaman'] !== '' && (!ctype_digit($d['halaman']) || (int) $d['halaman'] > 20000)) $e['halaman'] = 'Jumlah halaman tidak valid.';
    if ($d['kategori_id'] && !q('SELECT 1 FROM kategori WHERE id = ?', [$d['kategori_id']])->fetchColumn()) $e['kategori_id'] = 'Kategori tidak ditemukan.';
    $d['tahun'] = $d['tahun'] === '' ? null : (int) $d['tahun'];
    $d['halaman'] = $d['halaman'] === '' ? null : (int) $d['halaman'];
    $d['sinopsis'] = $d['sinopsis'] === '' ? null : $d['sinopsis'];
    return [$d, $e];
}

/** Tambah n eksemplar dengan kode barcode berurutan B0001-1, B0001-2, ... */
function tambah_eksemplar(int $bukuId, int $n, string $sumber): array
{
    $maks = (int) q("SELECT COALESCE(MAX(CAST(SUBSTRING_INDEX(kode, '-', -1) AS UNSIGNED)), 0) FROM eksemplar WHERE buku_id = ?", [$bukuId])->fetchColumn();
    $kode = [];
    for ($i = 1; $i <= $n; $i++) {
        $k = sprintf('B%04d-%d', $bukuId, $maks + $i);
        q("INSERT INTO eksemplar (buku_id, kode, status, sumber, created_at) VALUES (?, ?, 'tersedia', ?, NOW())", [$bukuId, $k, $sumber]);
        $kode[] = $k;
    }
    return $kode;
}
