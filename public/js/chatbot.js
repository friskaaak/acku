(function () {
    'use strict';

    var root = document.getElementById('acku-chat');
    if (!root) return;

    var launcher = root.querySelector('.chat-launcher');
    var panel = root.querySelector('.chat-panel');
    var closeBtn = root.querySelector('.chat-close');
    var resetBtn = root.querySelector('.chat-reset');
    var log = root.querySelector('.chat-log');
    var form = root.querySelector('.chat-form');
    var input = root.querySelector('.chat-input');
    var sendBtn = form.querySelector('button[type="submit"]');

    var cfg = {
        messageUrl: root.dataset.messageUrl,
        waUrl: root.dataset.waUrl || '#',
        contactUrl: root.dataset.contactUrl || '/kontak',
        maxLength: parseInt(root.dataset.maxLength, 10) || 300
    };

    var QUICK = [
        'Apa saja layanan ACKU?',
        'Berapa harga cuci AC?',
        'Apakah rumah saya masuk area layanan?',
        'Bagaimana cara memesan teknisi?',
        'Bagaimana aturan garansi?',
        'Bagaimana cara cek pesanan?'
    ];
    var TIMEOUT_MS = 12000;   // Disesuaikan dengan batas 10 detik Vercel + 2 detik ruang jaringan
    var COOLDOWN_MS = 2500;   // Jeda 2,5 detik setelah balasan muncul agar tidak terklik ganda
    var CACHE_TTL_MS = 300000; // Simpan jawaban pertanyaan pertama di browser selama 5 menit
    var MAX_NODES = 120;

    var busy = false;
    var started = false;
    var newConversation = true; // true = server menghapus riwayat lama pada pesan berikutnya
    var lastQuestion = '';

    // ---------- Util cache browser (aman untuk mode incognito) ----------
    function cacheKeyFor(text) {
        return 'acku_chat_v1_' + text.toLowerCase().replace(/\s+/g, ' ').trim();
    }

    function readCache(text) {
        try {
            var raw = sessionStorage.getItem(cacheKeyFor(text));
            if (!raw) return null;
            var item = JSON.parse(raw);
            if (!item || (Date.now() - item.ts) > CACHE_TTL_MS) {
                sessionStorage.removeItem(cacheKeyFor(text));
                return null;
            }
            return item.body;
        } catch (e) {
            return null;
        }
    }

    function writeCache(text, body) {
        try {
            sessionStorage.setItem(cacheKeyFor(text), JSON.stringify({
                ts: Date.now(),
                body: body
            }));
        } catch (e) {
            // Abaikan jika storage penuh atau diblokir browser
        }
    }

    // ---------- Util tampilan ----------
    function csrfToken() {
        var m = document.querySelector('meta[name="csrf-token"]');
        return m ? m.content : '';
    }

    function scrollDown() { log.scrollTop = log.scrollHeight; }

    function trimLog() {
        while (log.children.length > MAX_NODES) log.removeChild(log.firstChild);
    }

    // Hanya alamat relatif atau wa.me yang dijadikan tautan.
    function safeUrl(u, external) {
        if (typeof u !== 'string') return null;
        if (u.charAt(0) === '/' && u.charAt(1) !== '/') return u;
        if (external && /^https:\/\/wa\.me\//.test(u)) return u;
        return null;
    }

    function addMsg(text, who) {
        var el = document.createElement('div');
        el.className = 'chat-msg chat-' + who;
        el.textContent = text; // textContent: aman dari injeksi HTML
        log.appendChild(el);
        trimLog();
        scrollDown();
        return el;
    }

    function addNote(text) {
        var el = document.createElement('div');
        el.className = 'chat-src';
        el.textContent = text;
        log.appendChild(el);
        scrollDown();
    }

    function addTyping() {
        var el = document.createElement('div');
        el.className = 'chat-msg chat-bot chat-typing';
        el.setAttribute('role', 'status');
        el.setAttribute('aria-label', 'Asisten sedang mengetik');
        el.innerHTML = '<span class="chat-dots"><span></span><span></span><span></span></span>';
        log.appendChild(el);
        scrollDown();
        return el;
    }

    function addActions(items) {
        if (!items || !items.length) return null;

        var box = document.createElement('div');
        box.className = 'chat-actions';

        items.forEach(function (a) {
            var el;
            if (typeof a.onClick === 'function') {
                el = document.createElement('button');
                el.type = 'button';
                el.addEventListener('click', a.onClick);
            } else {
                var href = safeUrl(a.url, a.external);
                if (!href) return;
                el = document.createElement('a');
                el.href = href;
                if (a.external) { el.target = '_blank'; el.rel = 'noopener noreferrer'; }
            }
            el.className = 'btn btn-sm rounded-pill ' + (a.primary ? 'btn-primary' : 'btn-outline-primary');
            el.textContent = String(a.label || '');
            box.appendChild(el);
        });

        if (!box.children.length) return null;

        log.appendChild(box);
        trimLog();
        scrollDown();
        return box;
    }

    function setBusy(v) {
        busy = v;
        sendBtn.disabled = v;
        root.setAttribute('aria-busy', v ? 'true' : 'false');
    }

    function releaseBusyAfter(delayMs) {
        setTimeout(function () {
            setBusy(false);
            focusInput();
        }, delayMs);
    }

    function focusInput() {
        if (window.matchMedia && window.matchMedia('(pointer: fine)').matches) input.focus();
    }

    function removeQuick() {
        var q = log.querySelector('.chat-quick');
        if (q) q.remove();
    }

    function removeErrorButtons() {
        log.querySelectorAll('.chat-actions[data-error]').forEach(function (el) { el.remove(); });
    }

    function waOrContact(primary) {
        if (cfg.waUrl && cfg.waUrl !== '#') {
            return { label: 'Chat via WhatsApp', url: cfg.waUrl, external: true, primary: !!primary };
        }
        return { label: 'Halaman Kontak', url: cfg.contactUrl, primary: !!primary };
    }

    // ---------- Kondisi: sapaan awal ----------
    function greet() {
        addMsg('Halo! Aku Asisten ACKU. Aku bisa bantu soal layanan, harga, jadwal, area, garansi, dan cara pesan teknisi. Pilih pertanyaan di bawah atau ketik pertanyaanmu.', 'bot');
        addMsg('Pertanyaanmu diproses layanan AI (Gemini dari Google), jadi jangan tulis nomor telepon, alamat, atau kode pesanan di sini. Aku juga tidak bisa membuat pesanan atau mengecek status pesanan.', 'bot');

        var box = document.createElement('div');
        box.className = 'chat-quick';
        QUICK.forEach(function (q) {
            var b = document.createElement('button');
            b.type = 'button';
            b.className = 'btn btn-sm btn-outline-primary rounded-pill';
            b.textContent = q;
            b.addEventListener('click', function () { ask(q); });
            box.appendChild(b);
        });
        log.appendChild(box);
        scrollDown();
    }

    // ---------- Kondisi: error ----------
    function showError() {
        addMsg('Maaf, asisten sedang bermasalah. Hubungi kami via WhatsApp.', 'bot');
        var box = addActions([waOrContact(true), { label: 'Coba lagi', onClick: retry }]);
        if (box) box.dataset.error = '1';
    }

    function showTooMany() {
        addMsg('Pesanmu terlalu banyak dalam waktu singkat. Tunggu sekitar satu menit, lalu coba lagi.', 'bot');
        var box = addActions([waOrContact(false)]);
        if (box) box.dataset.error = '1';
    }

    function showExpired() {
        addMsg('Sesi halaman ini sudah habis. Muat ulang halaman, lalu coba lagi.', 'bot');
        var box = addActions([{ label: 'Muat ulang halaman', primary: true, onClick: function () { window.location.reload(); } }]);
        if (box) box.dataset.error = '1';
    }

    function retry() {
        ask(lastQuestion, true);
    }

    // ---------- Permintaan ke server ----------
    function request(text) {
        var ctrl = window.AbortController ? new AbortController() : null;
        var timer = ctrl ? setTimeout(function () { ctrl.abort(); }, TIMEOUT_MS) : null;

        return fetch(cfg.messageUrl, {
            method: 'POST',
            credentials: 'same-origin',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-CSRF-TOKEN': csrfToken(),
                'X-Requested-With': 'XMLHttpRequest'
            },
            body: JSON.stringify({ message: text, new_conversation: newConversation }),
            signal: ctrl ? ctrl.signal : undefined
        })
            .then(function (res) {
                return res.json().catch(function () { return null; }).then(function (body) {
                    return { status: res.status, ok: res.ok, body: body };
                });
            })
            .then(
                function (r) { if (timer) clearTimeout(timer); return r; },
                function (e) { if (timer) clearTimeout(timer); throw e; }
            );
    }

    // ---------- Kondisi: percakapan dan rekomendasi ----------
    function render(r) {
        var b = r.body;

        if (r.ok && b && b.success === true && typeof b.message === 'string') {
            newConversation = false; // riwayat server sudah dimulai
            addMsg(b.message, 'bot');

            if (b.source === 'ai' || b.source === 'cache') {
                addNote('Dijawab AI dari informasi resmi ACKU. Bisa keliru, pastikan ke admin untuk hal penting.');
            } else if (b.source === 'kb') {
                addNote('Jawaban resmi ACKU.');
            }

            var aksi = Array.isArray(b.actions) ? b.actions : [];
            addActions(aksi.map(function (a, i) {
                return { label: a.label, url: a.url, external: !!a.external, primary: i === 0 };
            }));
            return;
        }

        if (r.status === 422 && b && typeof b.message === 'string') { addMsg(b.message, 'bot'); return; }
        if (r.status === 419) { showExpired(); return; }
        if (r.status === 429) { showTooMany(); return; }

        showError();
    }

    function ask(text, silent) {
        text = String(text || '').trim();
        if (!text || busy) return;

        if (text.length > cfg.maxLength) {
            addMsg('Pesanmu terlalu panjang. Maksimal ' + cfg.maxLength + ' karakter.', 'bot');
            return;
        }

        removeQuick();
        removeErrorButtons();

        if (!silent) addMsg(text, 'user');
        lastQuestion = text;

        // Jika pertanyaan awal & tidak sedang retry, cek cache browser terlebih dahulu
        if (newConversation && !silent) {
            var cachedBody = readCache(text);
            if (cachedBody) {
                setBusy(true);
                render({ status: 200, ok: true, body: cachedBody });
                releaseBusyAfter(800); // jeda singkat cegah klik ganda tanpa memanggil server
                return;
            }
        }

        var wasNewConversation = newConversation;
        setBusy(true);
        var typing = addTyping();

        request(text)
            .then(function (r) {
                typing.remove();
                if (wasNewConversation && r.ok && r.body && r.body.success === true) {
                    writeCache(text, r.body);
                }
                render(r);
            })
            .catch(function () {
                if (typing.parentNode) typing.remove();
                showError();
            })
            .then(function () {
                releaseBusyAfter(COOLDOWN_MS);
            });
    }

    form.addEventListener('submit', function (e) {
        e.preventDefault();
        if (busy) return; // tunggu jawaban sebelumnya, teks tidak dihapus

        var text = input.value.trim();
        if (!text) return;

        input.value = '';
        ask(text);
    });

    function resetConversation() {
        if (busy) return;
        log.innerHTML = '';
        newConversation = true;
        lastQuestion = '';
        input.value = '';
        greet();
        focusInput();
    }
    resetBtn.addEventListener('click', resetConversation);

    // ---------- Buka dan tutup ----------
    function openPanel() {
        panel.hidden = false;
        launcher.setAttribute('aria-expanded', 'true');
        launcher.setAttribute('aria-label', 'Tutup Asisten ACKU');

        if (!started) {
            started = true;
            greet();
        }
        focusInput();
    }

    function closePanel() {
        panel.hidden = true;
        launcher.setAttribute('aria-expanded', 'false');
        launcher.setAttribute('aria-label', 'Buka Asisten ACKU');
        launcher.focus();
    }

    launcher.addEventListener('click', function () {
        if (panel.hidden) openPanel(); else closePanel();
    });
    closeBtn.addEventListener('click', closePanel);
    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape' && !panel.hidden) closePanel();
    });
})();