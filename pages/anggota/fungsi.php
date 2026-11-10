<?php
function validasi_anggota(array $in, int $id = 0): array
{
    $d = [
        'nama' => mb_substr(trim((string) ($in['nama'] ?? '')), 0, 100),
        'jenis' => ($in['jenis'] ?? '') === 'guru' ? 'guru' : 'siswa',
        'kelas' => mb_substr(trim((string) ($in['kelas'] ?? '')), 0, 20),
        'jk' => strtoupper(substr(trim((string) ($in['jk'] ?? 'L')), 0, 1)) === 'P' ? 'P' : 'L',
        'tgl_lahir' => trim((string) ($in['tgl_lahir'] ?? '')),
        'no_hp' => preg_replace('/[\s-]/', '', (string) ($in['no_hp'] ?? '')),
    ];
    $e = [];
    if (mb_strlen($d['nama']) < 3) $e['nama'] = 'Isi nama lengkap.';
    if ($d['jenis'] === 'siswa' && $d['kelas'] === '') $e['kelas'] = 'Isi kelas siswa.';
    if ($d['jenis'] === 'guru' && $d['kelas'] === '') $d['kelas'] = 'Guru';
    if ($d['tgl_lahir'] !== '' && (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $d['tgl_lahir']) || !strtotime($d['tgl_lahir']))) $e['tgl_lahir'] = 'Tanggal lahir tidak valid (format 2010-03-17).';
    if ($d['no_hp'] !== '' && !preg_match('/^(\+62|62|0)8[0-9]{7,12}$/', $d['no_hp'])) $e['no_hp'] = 'Nomor HP tidak valid.';
    if ($d['jenis'] === 'siswa' && $d['tgl_lahir'] === '') $e['tgl_lahir'] = 'Tanggal lahir siswa wajib (dipakai untuk cek pinjaman).';
    if ($d['jenis'] === 'guru' && $d['no_hp'] === '') $e['no_hp'] = 'Nomor HP guru wajib (dipakai untuk cek pinjaman).';
    $d['tgl_lahir'] = $d['tgl_lahir'] === '' ? null : $d['tgl_lahir'];
    return [$d, $e];
}

/** Kode anggota otomatis: S + tahun 2 digit + urut 4 digit (siswa), G + urut 4 digit (guru). */
function kode_anggota_baru(string $jenis): string
{
    $awalan = $jenis === 'guru' ? 'G' : 'S' . date('y');
    $maks = (int) q('SELECT COALESCE(MAX(CAST(SUBSTRING(kode, ?) AS UNSIGNED)), 0) FROM anggota WHERE kode LIKE ?', [strlen($awalan) + 1, $awalan . '%'])->fetchColumn();
    return $awalan . str_pad((string) ($maks + 1), 4, '0', STR_PAD_LEFT);
}
