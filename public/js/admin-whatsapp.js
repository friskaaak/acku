// Tautan WhatsApp tetap terbuka lewat atribut target="_blank".
// Skrip ini hanya mencatat log "chat dibuka" ke server.
(function () {
    var statusEl = document.getElementById('wa-log-status');

    function setStatus(text, cls) {
        if (!statusEl) return;
        statusEl.className = 'small mb-3 ' + (cls || '');
        statusEl.textContent = text;
    }

    document.addEventListener('click', function (e) {
        var link = e.target.closest('[data-wa-log-url]');
        if (!link) return;

        var meta = document.querySelector('meta[name="csrf-token"]');
        setStatus('Mencatat...', 'text-secondary');

        fetch(link.dataset.waLogUrl, {
            method: 'POST',
            keepalive: true,
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-CSRF-TOKEN': meta ? meta.content : ''
            },
            body: JSON.stringify({ type: link.dataset.waType })
        })
            .then(function (res) {
                return res.json().catch(function () { return {}; }).then(function (body) {
                    return { ok: res.ok, status: res.status, body: body };
                });
            })
            .then(function (r) {
                if (!r.ok) {
                    var msg = r.status === 419
                        ? 'Sesi habis. Muat ulang halaman, lalu coba lagi.'
                        : ((r.body && r.body.message) || 'Chat dibuka, tapi pencatatan gagal.');
                    setStatus(msg, 'text-danger');
                    return;
                }
                setStatus('Chat WhatsApp dibuka. Tekan kirim di WhatsApp untuk mengirim pesan. Catatan disimpan, halaman dimuat ulang...', 'text-success');
                setTimeout(function () { window.location.reload(); }, 1500);
            })
            .catch(function () {
                setStatus('Chat dibuka, tapi pencatatan gagal. Periksa koneksi, lalu muat ulang halaman.', 'text-danger');
            });
    });
})();