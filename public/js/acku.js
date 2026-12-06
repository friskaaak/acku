// Cegah kirim ganda untuk form yang punya atribut data-prevent-double.
document.addEventListener('submit', function (e) {
    var form = e.target;
    if (!form.matches('form[data-prevent-double]')) return;

    if (form.dataset.submitting === '1') {
        e.preventDefault();
        return;
    }
    form.dataset.submitting = '1';

    var btn = form.querySelector('[type="submit"]');
    if (btn) {
        btn.dataset.originalText = btn.innerHTML;
        btn.innerHTML = '<span class="spinner-border spinner-border-sm me-2" aria-hidden="true"></span>Memproses...';
        setTimeout(function () { btn.disabled = true; }, 0);
    }
});

// Setelah kembali lewat tombol Back, buka kembali tombol yang terkunci.
window.addEventListener('pageshow', function (e) {
    if (!e.persisted) return;
    document.querySelectorAll('form[data-prevent-double]').forEach(function (f) {
        f.dataset.submitting = '0';
        var btn = f.querySelector('[type="submit"]');
        if (btn && btn.dataset.originalText) {
            btn.disabled = false;
            btn.innerHTML = btn.dataset.originalText;
        }
    });
});