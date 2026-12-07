(() => {
    const form = document.querySelector('#booking-form');
    const money = value => new Intl.NumberFormat('id-ID', {style:'currency',currency:'IDR',maximumFractionDigits:0}).format(value || 0);
    if (form) {
        const service = form.querySelector('#booking-service');
        const units = form.querySelector('#booking-units');
        const extra = form.querySelector('#booking-extra');
        const optionLabel = form.querySelector('#option-label');
        const serviceDescription = form.querySelector('#service-description');
        const fields = {
            service: document.querySelector('#summary-service'), description: document.querySelector('#summary-description'),
            base: document.querySelector('#summary-base'), units: document.querySelector('#summary-units'),
            adjustment: document.querySelector('#summary-adjustment'), total: document.querySelector('#summary-total'),
            adjustmentRow: document.querySelector('#summary-adjustment-row'), unitLabels: document.querySelectorAll('.unit-label')
        };
        const updateEstimate = () => {
            const option = service.options[service.selectedIndex];
            if (!option) return;
            const type = option.dataset.type;
            const tariff = Number(option.dataset.tariff || 0);
            const addition = Number(option.dataset.extra || 0);
            const min = Number(option.dataset.min || 1);
            const discountMin = Number(option.dataset.discountMin || 0);
            const discount = Number(option.dataset.discount || 0);
            const unitName = {perawatan_luka:'kunjungan',fisioterapi:'sesi',pendampingan_lansia:'jam',pemeriksaan_rutin:'paket',ibu_bayi:'kunjungan'}[type] || 'unit';
            units.min = min;
            if (Number(units.value) < min) units.value = min;
            const amount = Math.max(min, Number(units.value || min));
            const optional = ['perawatan_luka','pemeriksaan_rutin'].includes(type);
            extra.checked = optional && extra.checked;
            extra.disabled = !optional;
            optionLabel.textContent = type === 'perawatan_luka' ? 'Luka kategori berat' : (type === 'pemeriksaan_rutin' ? 'Paket pemeriksaan lengkap' : 'Tidak ada biaya tambahan untuk layanan ini');
            form.querySelector('.check-field').classList.toggle('muted', !optional);
            const packageOnly = type === 'pemeriksaan_rutin';
            units.readOnly = packageOnly;
            units.value = packageOnly ? 1 : amount;
            const lineCount = packageOnly ? 1 : amount;
            const base = tariff * lineCount;
            const surcharge = optional && extra.checked ? addition : 0;
            const discounted = type === 'fisioterapi' && discountMin > 0 && amount >= discountMin ? base * discount / 100 : 0;
            const total = Math.max(0, base + surcharge - discounted);
            fields.service.textContent = option.text.split(' · ')[0];
            fields.description.textContent = option.dataset.description || 'Layanan homecare profesional dengan jadwal kunjungan teratur.';
            fields.base.textContent = money(base);
            fields.units.textContent = packageOnly ? '1 paket' : `${amount} ${unitName}`;
            fields.unitLabels.forEach(label => label.textContent = unitName);
            fields.adjustmentRow.classList.toggle('hidden', surcharge === 0 && discounted === 0);
            fields.adjustment.textContent = surcharge ? `+ ${money(surcharge)}` : `− ${money(discounted)}`;
            fields.total.textContent = money(total);
            serviceDescription.textContent = `Tarif ${money(tariff)} per ${unitName}${min > 1 ? ` · minimal ${min} ${unitName}` : ''}${type === 'fisioterapi' ? ` · diskon ${discount}% mulai ${discountMin} sesi` : ''}`;
            
        };
        service.addEventListener('change', updateEstimate);
        units.addEventListener('input', updateEstimate);
        extra.addEventListener('change', updateEstimate);
        updateEstimate();
    }
    document.querySelectorAll('[data-payment-method]').forEach(select => {
        const form = select.closest('form');
        const proof = form.querySelector('.payment-proof');
        const code = form.querySelector('.payment-code');
        const file = proof.querySelector('input[type=file]');
        const transaction = code.querySelector('input');
        const update = () => {
            const method = select.value;
            proof.classList.toggle('hidden', method === 'tunai');
            code.classList.toggle('hidden', method !== 'ewallet');
            file.required = method === 'transfer';
            transaction.required = method === 'ewallet' && !file.files.length;
        };
        select.addEventListener('change', update);
        file.addEventListener('change', () => { transaction.required = select.value === 'ewallet' && !file.files.length; });
        update();
    });
    document.querySelectorAll('form[data-confirm]').forEach(form => form.addEventListener('submit', event => {
        if (!window.confirm(form.dataset.confirm)) event.preventDefault();
    }));
    document.querySelectorAll('[data-slideshow]').forEach(slideshow => {
        const slides = [...slideshow.querySelectorAll('[data-slide]')];
        const dots = [...slideshow.querySelectorAll('[data-slide-to]')];
        if (slides.length < 2) return;
        let current = 0;
        let timer;
        const show = index => {
            current = (index + slides.length) % slides.length;
            slides.forEach((slide, i) => {
                slide.classList.toggle('is-active', i === current);
                slide.setAttribute('aria-hidden', i === current ? 'false' : 'true');
            });
            dots.forEach((dot, i) => {
                dot.classList.toggle('active', i === current);
                dot.setAttribute('aria-pressed', i === current ? 'true' : 'false');
            });
        };
        const stop = () => window.clearInterval(timer);
        const start = () => {
            stop();
            if (!window.matchMedia('(prefers-reduced-motion: reduce)').matches) timer = window.setInterval(() => show(current + 1), 5200);
        };
        slideshow.querySelector('[data-slide-prev]')?.addEventListener('click', () => { show(current - 1); start(); });
        slideshow.querySelector('[data-slide-next]')?.addEventListener('click', () => { show(current + 1); start(); });
        dots.forEach(dot => dot.addEventListener('click', () => { show(Number(dot.dataset.slideTo)); start(); }));
        slideshow.addEventListener('mouseenter', stop);
        slideshow.addEventListener('mouseleave', start);
        slideshow.addEventListener('focusin', stop);
        slideshow.addEventListener('focusout', start);
        start();
    });
})();
