// Konfirmasi aksi penting
document.querySelectorAll('form[data-yakin]').forEach(function (f) {
    f.addEventListener('submit', function (e) { if (!confirm(f.dataset.yakin)) e.preventDefault(); });
});
// Filter berubah = langsung tampilkan
document.querySelectorAll('form[data-auto] select').forEach(function (el) {
    el.addEventListener('change', function () { el.form.submit(); });
});
// Menu samping di HP
var bm = document.getElementById('buka-menu'), sp = document.getElementById('samping');
if (bm && sp) {
    bm.addEventListener('click', function () { sp.classList.add('buka'); });
    sp.addEventListener('click', function (e) { if (e.target === sp) sp.classList.remove('buka'); });
}
// Kolom pindai: selalu fokus agar scanner barcode (yang bekerja seperti keyboard) langsung terisi
var pindai = document.querySelector('[data-pindai]');
if (pindai) { pindai.focus(); pindai.select(); }
// Cegah klik dobel pada tombol simpan (kecuali bila pengiriman dibatalkan, mis. konfirmasi ditolak)
document.querySelectorAll('form[method=post]').forEach(function (f) {
    f.addEventListener('submit', function (ev) {
        setTimeout(function () {
            if (ev.defaultPrevented) return;
            f.querySelectorAll('button').forEach(function (b) { b.disabled = true; });
        }, 0);
    });
});
