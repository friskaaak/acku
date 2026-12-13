(function () {
    var form = document.getElementById('booking-form');
    if (!form) return;

    var serviceEl = document.getElementById('service_id');
    var typeEl = document.getElementById('ac_type');
    var capEl = document.getElementById('ac_capacity');
    var qtyEl = document.getElementById('quantity');
    var phoneEl = document.getElementById('customer_phone');
    var dateEl = document.getElementById('visit_date');
    var slotBox = document.getElementById('slot-box');
    var slotMsg = document.getElementById('slot-message');
    var slotErr = document.getElementById('slot-error');
    var retryBtn = document.getElementById('retry-submit');

    var SLOT_CACHE_TTL_MS = 60000; // Simpan pilihan jam per tanggal di browser selama 60 detik
    var activeSlotCtrl = null;     // Batalkan request lama jika user cepat mengganti tanggal

    var typeMultipliers = {};
    var capacityMultipliers = {};
    try {
        typeMultipliers = JSON.parse(form.dataset.typeMultipliers || '{}');
        capacityMultipliers = JSON.parse(form.dataset.capacityMultipliers || '{}');
    } catch (e) {}

    // ---------- Util cache slot tanggal (aman untuk mode incognito) ----------
    function readSlotCache(date) {
        try {
            var raw = sessionStorage.getItem('acku_slot_v1_' + date);
            if (!raw) return null;
            var item = JSON.parse(raw);
            if (!item || (Date.now() - item.ts) > SLOT_CACHE_TTL_MS) {
                sessionStorage.removeItem('acku_slot_v1_' + date);
                return null;
            }
            return item.slots;
        } catch (e) {
            return null;
        }
    }

    function writeSlotCache(date, slots) {
        try {
            sessionStorage.setItem('acku_slot_v1_' + date, JSON.stringify({
                ts: Date.now(),
                slots: slots
            }));
        } catch (e) {}
    }

    // ---------- Ringkasan & estimasi (hanya tampilan; server menghitung ulang) ----------
    function rupiah(n) {
        return 'Rp.' + String(n).replace(/\B(?=(\d{3})+(?!\d))/g, '.') + ',-';
    }

    function calcUnitPrice(basePrice, acType, acCap) {
        var tMult = acType && typeMultipliers[acType] ? parseFloat(typeMultipliers[acType]) : 1.0;
        var cMult = acCap && capacityMultipliers[acCap] ? parseFloat(capacityMultipliers[acCap]) : 1.0;
        return Math.round((basePrice * tMult * cMult) / 5000) * 5000;
    }

    function updateSummary() {
        var opt = serviceEl.options[serviceEl.selectedIndex];
        var qty = parseInt(qtyEl.value, 10);
        var acType = typeEl ? typeEl.value : '';
        var acCap = capEl ? capEl.value : '';
        var hasService = opt && opt.value !== '';
        var basePrice = hasService && opt.dataset.price !== '' ? parseInt(opt.dataset.price, 10) : null;

        document.getElementById('sum-service').textContent = hasService ? opt.dataset.name : '-';

        var specParts = [];
        if (acType) specParts.push(acType);
        if (acCap) specParts.push(acCap + ' PK');
        document.getElementById('sum-spec').textContent = specParts.length > 0 ? specParts.join(' • ') : 'Standar (Split 0.5–1 PK)';

        document.getElementById('sum-qty').textContent = qty > 0 ? qty + ' unit' : '-';

        var unitEl = document.getElementById('sum-unit-price');
        var est = document.getElementById('estimate-price');

        if (!hasService) {
            unitEl.textContent = '-';
            est.textContent = '-';
        } else if (basePrice === null) {
            unitEl.textContent = 'Menyesuaikan';
            est.textContent = 'Harga menyesuaikan';
        } else {
            var unitPrice = calcUnitPrice(basePrice, acType, acCap);
            unitEl.textContent = rupiah(unitPrice);
            est.textContent = qty > 0 ? rupiah(unitPrice * qty) : '-';
        }
    }

    serviceEl.addEventListener('change', updateSummary);
    if (typeEl) typeEl.addEventListener('change', updateSummary);
    if (capEl) capEl.addEventListener('change', updateSummary);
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
        if (activeSlotCtrl) {
            activeSlotCtrl.abort();
            activeSlotCtrl = null;
        }

        if (!date) {
            clearSlots('Pilih tanggal dulu untuk melihat jam yang tersedia.');
            return;
        }

        // 1. Cek cache browser terlebih dahulu agar bolak-balik tanggal tidak hit server
        var cachedSlots = readSlotCache(date);
        if (cachedSlots) {
            renderSlots(cachedSlots);
            return;
        }

        slotMsg.textContent = 'Memuat jam yang tersedia...';
        slotBox.innerHTML = '';

        var ctrl = window.AbortController ? new AbortController() : null;
        activeSlotCtrl = ctrl;

        fetch(form.dataset.slotsUrl + '?tanggal=' + encodeURIComponent(date), {
            headers: { 'Accept': 'application/json' },
            signal: ctrl ? ctrl.signal : undefined
        })
            .then(function (res) {
                return res.json().then(function (body) { return { ok: res.ok, body: body }; });
            })
            .then(function (r) {
                if (activeSlotCtrl === ctrl) activeSlotCtrl = null;

                if (!r.ok) {
                    var msg = (r.body && r.body.errors && r.body.errors.tanggal && r.body.errors.tanggal[0])
                        || 'Jam tidak bisa dimuat untuk tanggal ini.';
                    clearSlots(msg);
                    return;
                }

                // 2. Simpan hasil slot tanggal ini ke cache browser selama 60 detik
                writeSlotCache(date, r.body.slots);
                renderSlots(r.body.slots);
            })
            .catch(function (err) {
                if (err && err.name === 'AbortError') return;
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