(function () {
    var form = document.getElementById('settle-form');
    if (!form) return;

    var list = document.getElementById('extras-list');
    var tpl = document.getElementById('extra-template');
    var addBtn = document.getElementById('add-extra');
    var svc = document.getElementById('service_price');
    var disc = document.getElementById('discount');
    var totalEl = document.getElementById('total-final');
    var warn = document.getElementById('total-warning');
    var openBtn = document.getElementById('btn-open-confirm');
    var confirmBtn = document.getElementById('btn-confirm-pay');
    var cash = document.getElementById('cash_confirmed');
    var modalEl = document.getElementById('confirmPayModal');
    var modalTotal = document.getElementById('modal-total');
    var MAX_ROWS = 10;

    function num(v) {
        var n = parseInt(v, 10);
        return isNaN(n) || n < 0 ? 0 : n;
    }
    function rupiah(n) {
        return (n < 0 ? '-' : '') + 'Rp.' + String(Math.abs(n)).replace(/\B(?=(\d{3})+(?!\d))/g, '.') + ',-';
    }
    function rows() { return list.querySelectorAll('.extra-row'); }

    // Hanya tampilan; server menghitung ulang semuanya.
    function total() {
        var sum = num(svc.value);
        list.querySelectorAll('.extra-amount').forEach(function (i) { sum += num(i.value); });
        return sum - num(disc.value);
    }

    // Nama dan nominal biaya tambahan harus diisi berpasangan.
    function checkPairs() {
        rows().forEach(function (row) {
            var n = row.querySelector('.extra-name');
            var a = row.querySelector('.extra-amount');
            n.setCustomValidity('');
            a.setCustomValidity('');
            var hasName = n.value.trim() !== '';
            var hasAmount = a.value.trim() !== '';
            if (hasName && !hasAmount) a.setCustomValidity('Isi nominal biaya tambahan.');
            if (!hasName && hasAmount) n.setCustomValidity('Isi nama biaya tambahan.');
        });
    }

    function refresh() {
        var t = total();
        totalEl.textContent = rupiah(t);
        warn.classList.toggle('d-none', t >= 0);
        checkPairs();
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
        if (total() < 0) {
            warn.classList.remove('d-none');
            disc.focus();
            return;
        }
        if (!form.reportValidity()) return;

        modalTotal.textContent = rupiah(total());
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