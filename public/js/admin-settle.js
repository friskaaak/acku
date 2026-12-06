(function () {
    var form = document.getElementById('settle-form');
    if (!form) return;

    var list = document.getElementById('extras-list');
    var tpl = document.getElementById('extra-template');
    var addBtn = document.getElementById('add-extra');
    var svc = document.getElementById('service_price');
    var disc = document.getElementById('discount_percent');
    var discPreview = document.getElementById('discount-preview');
    var totalEl = document.getElementById('total-final');
    var warn = document.getElementById('total-warning');
    var openBtn = document.getElementById('btn-open-confirm');
    var confirmBtn = document.getElementById('btn-confirm-pay');
    var cash = document.getElementById('cash_confirmed');
    var modalEl = document.getElementById('confirmPayModal');
    var modalTotal = document.getElementById('modal-total');
    var MAX_ROWS = 10;

    function isValidMoneyFormat(v) {
        var raw = String(v || '').trim();
        return raw !== '' && /^\d[\d.,]*$/.test(raw);
    }

    function parseMoney(v) {
        var raw = String(v || '').trim();
        if (!isValidMoneyFormat(raw)) return 0;
        var n = parseInt(raw.replace(/[.,]/g, ''), 10);
        return isNaN(n) || n < 0 ? 0 : n;
    }

    function parsePercent(v) {
        var raw = String(v || '').trim().replace(',', '.');
        if (raw === '') return 0;
        var n = parseFloat(raw);
        return isNaN(n) || n < 0 ? 0 : n;
    }

    function rupiah(n) {
        return (n < 0 ? '-' : '') + 'Rp.' + String(Math.abs(n)).replace(/\B(?=(\d{3})+(?!\d))/g, '.') + ',-';
    }

    function rows() { return list.querySelectorAll('.extra-row'); }

    // Hanya tampilan; server menghitung ulang semuanya.
    function breakdown() {
        var subtotal = parseMoney(svc.value);
        list.querySelectorAll('.extra-amount').forEach(function (i) {
            subtotal += parseMoney(i.value);
        });
        var pct = parsePercent(disc.value);
        var discountAmount = Math.round(subtotal * (pct / 100));
        return {
            subtotal: subtotal,
            pct: pct,
            discountAmount: discountAmount,
            total: subtotal - discountAmount
        };
    }

    // Validasi format harga jasa, pasangan biaya tambahan, dan batas persen diskon.
    function checkInputs() {
        svc.setCustomValidity('');
        if (svc.value.trim() !== '' && !isValidMoneyFormat(svc.value)) {
            svc.setCustomValidity('Gunakan angka, titik, atau koma saja (contoh: 75.000).');
        }

        disc.setCustomValidity('');
        var pct = parsePercent(disc.value);
        if (pct > 100) {
            disc.setCustomValidity('Diskon maksimal 100%.');
        }

        rows().forEach(function (row) {
            var n = row.querySelector('.extra-name');
            var a = row.querySelector('.extra-amount');
            n.setCustomValidity('');
            a.setCustomValidity('');
            var hasName = n.value.trim() !== '';
            var rawAmount = a.value.trim();
            var hasAmount = rawAmount !== '';

            if (hasName && !hasAmount) {
                a.setCustomValidity('Isi nominal biaya tambahan.');
            } else if (hasAmount && (!isValidMoneyFormat(rawAmount) || parseMoney(rawAmount) < 1)) {
                a.setCustomValidity('Nominal tidak valid. Contoh: 30.000 atau 30,000.');
            }
            if (!hasName && hasAmount) {
                n.setCustomValidity('Isi nama biaya tambahan.');
            }
        });
    }

    function refresh() {
        var b = breakdown();
        totalEl.textContent = rupiah(b.total);
        warn.classList.toggle('d-none', b.pct <= 100 && b.total >= 0);

        if (discPreview) {
            if (b.pct > 100) {
                discPreview.textContent = 'Diskon tidak boleh lebih dari 100%.';
                discPreview.classList.add('text-danger');
            } else if (b.pct > 0) {
                discPreview.textContent = 'Potongan diskon ' + b.pct + '%: - ' + rupiah(b.discountAmount);
                discPreview.classList.remove('text-danger');
            } else {
                discPreview.textContent = 'Kosongkan jika tidak ada diskon (0–100%).';
                discPreview.classList.remove('text-danger');
            }
        }

        checkInputs();
        addBtn.disabled = rows().length >= MAX_ROWS;
    }

    function reindex() {
        rows().forEach(function (row, i) {
            row.querySelectorAll('input').forEach(function (inp) {
                inp.name = inp.name.replace(/extras\[[^\]]*\]/, 'extras[' + i + ']');
            });
        });
    }

    addBtn.addEventListener('click', function () {
        if (rows().length >= MAX_ROWS) return;
        list.insertAdjacentHTML('beforeend', tpl.innerHTML.replace(/__INDEX__/g, rows().length));
        reindex();
        refresh();
    });

    list.addEventListener('click', function (e) {
        var btn = e.target.closest('.btn-remove-extra');
        if (!btn) return;
        var row = btn.closest('.extra-row');
        if (rows().length === 1) {
            row.querySelectorAll('input').forEach(function (i) { i.value = ''; i.classList.remove('is-invalid'); });
        } else {
            row.remove();
            reindex();
        }
        refresh();
    });

    form.addEventListener('input', refresh);
    refresh();

    // Tombol utama hanya membuka dialog; belum mengubah apa pun.
    openBtn.addEventListener('click', function () {
        refresh();
        var b = breakdown();
        if (b.pct > 100 || b.total < 0) {
            warn.classList.remove('d-none');
            disc.focus();
            return;
        }
        if (!form.reportValidity()) return;

        modalTotal.textContent = rupiah(b.total);
        bootstrap.Modal.getOrCreateInstance(modalEl).show();
    });

    // Baru di sini form benar-benar dikirim, dan tombol dikunci supaya tidak terkirim dua kali.
    confirmBtn.addEventListener('click', function () {
        cash.value = '1';
        confirmBtn.disabled = true;
        openBtn.disabled = true;
        confirmBtn.innerHTML = '<span class="spinner-border spinner-border-sm me-2" aria-hidden="true"></span>Memproses...';
        form.submit();
    });
})();