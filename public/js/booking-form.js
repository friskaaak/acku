(function () {
    var form = document.getElementById('booking-form');
    if (!form) return;

    var serviceEl = document.getElementById('service_id');
    var qtyEl = document.getElementById('quantity');
    var phoneEl = document.getElementById('customer_phone');
    var dateEl = document.getElementById('visit_date');
    var slotBox = document.getElementById('slot-box');
    var slotMsg = document.getElementById('slot-message');
    var slotErr = document.getElementById('slot-error');
    var retryBtn = document.getElementById('retry-submit');

    // ---------- Ringkasan & estimasi (hanya tampilan; server menghitung ulang) ----------
    function rupiah(n) {
        return 'Rp.' + String(n).replace(/\B(?=(\d{3})+(?!\d))/g, '.') + ',-';
    }
    function updateSummary() {
        var opt = serviceEl.options[serviceEl.selectedIndex];
        var qty = parseInt(qtyEl.value, 10);
        var hasService = opt && opt.value !== '';
        var price = hasService && opt.dataset.price ? parseInt(opt.dataset.price, 10) : null;

        document.getElementById('sum-service').textContent = hasService ? opt.dataset.name : '-';
        document.getElementById('sum-qty').textContent = qty > 0 ? qty + ' unit' : '-';

        var est = document.getElementById('estimate-price');
        if (!hasService) est.textContent = '-';
        else if (price === null) est.textContent = 'Harga menyesuaikan';
        else est.textContent = qty > 0 ? rupiah(price * qty) : '-';
    }
    serviceEl.addEventListener('change', updateSummary);
    qtyEl.addEventListener('input', updateSummary);
    updateSummary();

    // ---------- Validasi nomor WhatsApp ----------
    function validPhone(v) {
        var d = (v || '').replace(/\D+/g, '');
        if (d.indexOf('0') === 0) d = '62' + d.slice(1);
        else if (d.indexOf('8') === 0) d = '62' + d;
        return /^628\d{8,11}$/.test(d);
    }
    function checkPhone() {
        phoneEl.setCustomValidity(validPhone(phoneEl.value) ? '' : 'Nomor WhatsApp tidak valid');
    }
    phoneEl.addEventListener('input', checkPhone);
    checkPhone();

    // ---------- Slot jam ----------
    var selectedTime = form.dataset.oldTime || '';

    function clearSlots(message) {
        slotBox.innerHTML = '';
        slotMsg.textContent = message;
    }

    function renderSlots(slots) {
        slotBox.innerHTML = '';
        var anyAvailable = false;

        slots.forEach(function (s) {
            var id = 'slot-' + s.time.replace('.', '');
            var col = document.createElement('div');
            col.className = 'col-6 col-sm-4';

            var input = document.createElement('input');
            input.type = 'radio';
            input.className = 'btn-check';
            input.name = 'visit_time';
            input.id = id;
            input.value = s.time;
            input.disabled = !s.available;
            if (s.available) anyAvailable = true;
            if (s.available && selectedTime === s.time) input.checked = true;
            input.addEventListener('change', function () {
                selectedTime = input.value;
                slotErr.classList.add('d-none');
            });

            var label = document.createElement('label');
            label.className = 'btn btn-outline-primary w-100 slot-btn';
            label.htmlFor = id;
            label.textContent = s.available ? s.time : s.time + ' (Tidak tersedia)';

            col.appendChild(input);
            col.appendChild(label);
            slotBox.appendChild(col);
        });

        slotMsg.textContent = anyAvailable
            ? 'Pilih jam kunjungan yang tersedia.'
            : 'Semua jam di tanggal ini penuh. Coba pilih tanggal lain.';
    }

    function loadSlots() {
        var date = dateEl.value;
        if (!date) { clearSlots('Pilih tanggal dulu untuk melihat jam yang tersedia.'); return; }

        slotMsg.textContent = 'Memuat jam yang tersedia...';
        slotBox.innerHTML = '';

        fetch(form.dataset.slotsUrl + '?tanggal=' + encodeURIComponent(date), {
            headers: { 'Accept': 'application/json' }
        })
            .then(function (res) {
                return res.json().then(function (body) { return { ok: res.ok, body: body }; });
            })
            .then(function (r) {
                if (!r.ok) {
                    var msg = (r.body && r.body.errors && r.body.errors.tanggal && r.body.errors.tanggal[0])
                        || 'Jam tidak bisa dimuat untuk tanggal ini.';
                    clearSlots(msg);
                    return;
                }
                renderSlots(r.body.slots);
            })
            .catch(function () {
                clearSlots('Gagal memuat jam. Periksa koneksi internet, lalu pilih tanggal lagi.');
            });
    }
    dateEl.addEventListener('change', function () { selectedTime = ''; loadSlots(); });
    if (dateEl.value) loadSlots();

    // ---------- Validasi sisi client sebelum kirim ----------
    form.addEventListener('submit', function (e) {
        checkPhone();
        var timeChosen = form.querySelector('input[name="visit_time"]:checked');
        var valid = form.checkValidity();

        if (!timeChosen) {
            slotErr.textContent = 'Pilih salah satu jam yang tersedia.';
            slotErr.classList.remove('d-none');
        }

        if (!valid || !timeChosen) {
            e.preventDefault();
            e.stopPropagation(); // mencegah tombol terkunci (loading) oleh acku.js
            form.classList.add('was-validated');
            var first = form.querySelector(':invalid') || slotBox;
            if (first.scrollIntoView) first.scrollIntoView({ behavior: 'smooth', block: 'center' });
            if (first.focus) first.focus({ preventScroll: true });
        }
    });

    // ---------- Tombol "Coba kirim lagi" ----------
    if (retryBtn) {
        retryBtn.addEventListener('click', function () {
            if (form.requestSubmit) form.requestSubmit();
            else form.submit();
        });
    }
})();