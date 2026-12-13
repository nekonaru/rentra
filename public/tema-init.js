/* Inisialisasi tema sebelum render pertama agar tidak ada kilatan terang.
   Dimuat sinkron di <head>; logika toggle tetap di bundle utama. */
(function () {
    var kunci = 'rentra-tema';
    var tersimpan = null;
    try {
        tersimpan = localStorage.getItem(kunci);
    } catch (e) {
        tersimpan = null;
    }
    var media = window.matchMedia('(prefers-color-scheme: dark)');
    var gelap = tersimpan ? tersimpan === 'gelap' : media.matches;

    document.documentElement.classList.toggle('dark', gelap);

    if (!tersimpan && media.addEventListener) {
        media.addEventListener('change', function (event) {
            document.documentElement.classList.toggle('dark', event.matches);
        });
    }
})();
