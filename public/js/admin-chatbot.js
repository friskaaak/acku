(function () {
    // ---------- Dialog konfirmasi hapus ----------
    var modal = document.getElementById('hapusModal');

    if (modal) {
        var form = document.getElementById('hapus-form');
        var judul = document.getElementById('hapus-judul');
        var bawaan = document.getElementById('hapus-bawaan');

        modal.addEventListener('show.bs.modal', function (e) {
            var btn = e.relatedTarget;
            if (!btn) return;

            form.action = btn.dataset.action;
            judul.textContent = btn.dataset.title; // textContent: aman dari injeksi HTML
            bawaan.classList.toggle('d-none', btn.dataset.seeded !== '1');
        });
    }

    // ---------- Penghitung karakter jawaban ----------
    var jawaban = document.getElementById('answer');
    var hitung = document.getElementById('answer-count');

    if (jawaban && hitung) {
        var perbarui = function () { hitung.textContent = jawaban.value.length; };
        jawaban.addEventListener('input', perbarui);
        perbarui();
    }
})();