(() => {
    const currency = value => new Intl.NumberFormat('id-ID', {
        style: 'currency',
        currency: 'IDR',
        maximumFractionDigits: 0,
    }).format(value || 0);

    const toast = message => {
        const notice = document.querySelector('[data-care-toast]');
        if (!notice) return;

        notice.textContent = message;
        notice.classList.add('is-visible');
        window.clearTimeout(toast.timer);
        toast.timer = window.setTimeout(() => notice.classList.remove('is-visible'), 3600);
    };

    const successFlash = document.querySelector('[data-flash-toast].alert-success');
    if (successFlash) toast(successFlash.textContent.trim());

    const dialogs = [...document.querySelectorAll('dialog.care-modal')];
    const openDialog = dialog => {
        if (!dialog || dialog.open) return;
        dialog.showModal();
        document.body.classList.add('modal-open');
    };
    const closeDialog = dialog => {
        if (dialog?.open) dialog.close();
    };

    const filterNurseOptions = (select, serviceId) => {
        if (!select) return;
        let selectedStillAvailable = true;

        [...select.options].slice(1).forEach(option => {
            const supportedServices = (option.dataset.serviceIds || '')
                .split(',')
                .filter(Boolean);
            const available = supportedServices.includes(String(serviceId));
            option.disabled = !available;
            option.hidden = !available;
            if (option.selected && !available) selectedStillAvailable = false;
        });

        if (!selectedStillAvailable) select.value = '';
    };

    dialogs.forEach(dialog => {
        dialog.addEventListener('close', () => {
            if (!dialogs.some(item => item.open)) {
                document.body.classList.remove('modal-open');
            }
        });
        dialog.addEventListener('click', event => {
            if (event.target === dialog) closeDialog(dialog);
        });
        dialog.querySelectorAll('[data-modal-close]').forEach(button => {
            button.addEventListener('click', () => closeDialog(dialog));
        });
    });

    document.querySelectorAll('[data-nav-toggle]').forEach(toggle => {
        const menu = document.querySelector(toggle.getAttribute('aria-controls'));
        if (!menu) return;

        toggle.addEventListener('click', () => {
            const isOpen = menu.classList.toggle('is-open');
            toggle.setAttribute('aria-expanded', String(isOpen));
            toggle.setAttribute('aria-label', isOpen ? 'Tutup menu navigasi' : 'Buka menu navigasi');
        });
        menu.querySelectorAll('a').forEach(link => link.addEventListener('click', () => {
            menu.classList.remove('is-open');
            toggle.setAttribute('aria-expanded', 'false');
        }));
    });

    document.querySelectorAll('[data-auth-open]').forEach(button => {
        button.addEventListener('click', event => {
            const modal = document.querySelector('#auth-modal');
            if (!modal) return;
            event.preventDefault();
            const tab = button.dataset.authOpen;
            setAuthTab(tab === 'register' ? 'register' : 'login');
            openDialog(modal);
        });
    });

    const authTabs = [...document.querySelectorAll('[data-auth-tab]')];
    const authPanels = [...document.querySelectorAll('[data-auth-panel]')];
    function setAuthTab(name) {
        authTabs.forEach(tab => {
            const active = tab.dataset.authTab === name;
            tab.classList.toggle('active', active);
            tab.setAttribute('aria-selected', String(active));
        });
        authPanels.forEach(panel => panel.classList.toggle('hidden', panel.dataset.authPanel !== name));
        const title = document.querySelector('#auth-modal-title');
        if (title) title.textContent = name === 'register' ? 'Buat akun pasien' : 'Selamat datang';
    }
    authTabs.forEach(tab => tab.addEventListener('click', () => setAuthTab(tab.dataset.authTab)));

    document.querySelectorAll('[data-booking-open]').forEach(button => {
        button.addEventListener('click', event => {
            const modal = document.querySelector('#booking-modal');
            if (!modal) return;
            event.preventDefault();
            const selectedId = button.dataset.serviceId;
            const select = modal.querySelector('#quick-service');
            if (selectedId && select) {
                select.value = selectedId;
                select.dispatchEvent(new Event('change', { bubbles: true }));
            }
            const nurseSelect = modal.querySelector('#quick-nurse');
            if (nurseSelect) {
                nurseSelect.value = button.dataset.nurseId || '';
                filterNurseOptions(nurseSelect, select?.value || '');
            }
            openDialog(modal);
        });
    });

    document.querySelectorAll('[data-consult-open]').forEach(button => {
        button.addEventListener('click', () => openDialog(document.querySelector('#consult-modal')));
    });

    const quickBooking = document.querySelector('#quick-booking-form');
    if (quickBooking) {
        const service = quickBooking.querySelector('#quick-service');
        const nurse = quickBooking.querySelector('#quick-nurse');
        const units = quickBooking.querySelector('#quick-units');
        const estimate = quickBooking.querySelector('[data-quick-estimate]');
        const updateEstimate = () => {
            const option = service.options[service.selectedIndex];
            if (!option?.value) {
                estimate.textContent = 'Pilih layanan';
                return;
            }
            const minimum = Number(option.dataset.min || 1);
            const packageOnly = option.dataset.type === 'pemeriksaan_rutin';
            units.min = minimum;
            units.readOnly = packageOnly;
            units.value = packageOnly ? 1 : Math.max(minimum, Number(units.value || minimum));
            estimate.textContent = `${currency(Number(option.dataset.price) * Number(units.value))} / ${option.dataset.unit}`;
            filterNurseOptions(nurse, option.value);
        };
        service.addEventListener('change', updateEstimate);
        units.addEventListener('input', updateEstimate);
        updateEstimate();
    }

    let detailServiceId = '';
    let detailNurseId = '';
    document.querySelectorAll('[data-detail-open]').forEach(button => {
        button.addEventListener('click', () => {
            const modal = document.querySelector('#detail-modal');
            if (!modal) return;
            detailServiceId = button.dataset.detailService || '';
            detailNurseId = button.dataset.detailNurse || '';
            const isNurse = button.dataset.detailKind === 'nurse';
            modal.dataset.detailKind = isNurse ? 'nurse' : 'service';
            modal.querySelector('[data-detail-title]').textContent = button.dataset.detailTitle || 'Detail Carevia';
            modal.querySelector('[data-detail-type-label]').textContent = button.dataset.detailType || 'INFORMASI CAREVIA';
            modal.querySelector('[data-detail-description]').textContent = button.dataset.detailDescription || '';
            const servicePanel = modal.querySelector('[data-detail-service-panel]');
            const nursePanel = modal.querySelector('[data-detail-nurse-panel]');
            servicePanel.hidden = isNurse;
            nursePanel.hidden = !isNurse;

            if (isNurse) {
                const experience = Number(button.dataset.detailExperience || 0);
                modal.querySelector('[data-detail-experience]').textContent = experience > 0
                    ? `${experience} tahun`
                    : 'Belum dicantumkan';
                modal.querySelector('[data-detail-status]').textContent = button.dataset.detailStatus || 'Status belum tersedia';
                modal.querySelector('[data-detail-str]').textContent = button.dataset.detailStr || 'Belum tersedia';

                const skills = (button.dataset.detailSkills || '')
                    .split(',')
                    .map(skill => skill.trim())
                    .filter(Boolean);
                const skillList = modal.querySelector('[data-detail-skills]');
                modal.querySelector('[data-detail-skill-count]').textContent = `${skills.length} bidang`;
                modal.querySelector('[data-detail-service-title]').textContent = button.dataset.detailServiceTitle
                    || 'Admin Carevia akan membantu memilih layanan yang sesuai';
                skillList.replaceChildren();

                if (skills.length === 0) {
                    const emptySkill = document.createElement('span');
                    emptySkill.className = 'detail-skill-chip detail-skill-empty';
                    emptySkill.textContent = 'Keahlian belum dicantumkan';
                    skillList.append(emptySkill);
                } else {
                    skills.forEach(skill => {
                        const chip = document.createElement('span');
                        chip.className = 'detail-skill-chip';
                        chip.textContent = skill;
                        skillList.append(chip);
                    });
                }
            } else {
                const unit = button.dataset.detailUnit || 'kunjungan';
                const durationMinutes = Number(button.dataset.detailDuration || 0);
                const duration = durationMinutes >= 60 && durationMinutes % 60 === 0
                    ? `${durationMinutes / 60} jam`
                    : `${durationMinutes} menit`;
                const minimum = Number(button.dataset.detailMinimum || 1);
                const discountMinimum = Number(button.dataset.detailDiscountMinimum || 0);
                const discountPercent = Number(button.dataset.detailDiscountPercent || 0);

                modal.querySelector('[data-detail-price]').textContent = button.dataset.detailPrice || 'Hubungi Carevia';
                modal.querySelector('[data-detail-unit-label]').textContent = `per ${unit}`;
                modal.querySelector('[data-detail-extra]').textContent = button.dataset.detailExtra || 'Tidak ada';
                modal.querySelector('[data-detail-duration]').textContent = durationMinutes > 0 ? duration : 'Dikonfirmasi saat pemesanan';
                modal.querySelector('[data-detail-minimum]').textContent = `${minimum} ${unit}`;
                modal.querySelector('[data-detail-unit]').textContent = unit.charAt(0).toUpperCase() + unit.slice(1);
                modal.querySelector('[data-detail-discount]').textContent = discountMinimum > 0 && discountPercent > 0
                    ? `Diskon ${discountPercent}% mulai ${discountMinimum} ${unit}`
                    : 'Tarif reguler';
            }

            const image = modal.querySelector('[data-detail-image]');
            image.src = button.dataset.detailImage || 'assets/img/team/dokter-01-pria.png';
            image.alt = isNurse
                ? `Foto tenaga kesehatan ${button.dataset.detailTitle || 'Carevia'}`
                : `Ilustrasi layanan ${button.dataset.detailTitle || 'Carevia'}`;
            modal.querySelector('[data-detail-book-label]').textContent = isNurse
                ? 'Pilih perawat ini'
                : 'Pesan layanan ini';
            openDialog(modal);
        });
    });
    document.querySelector('[data-detail-book]')?.addEventListener('click', () => {
        closeDialog(document.querySelector('#detail-modal'));
        const modal = document.querySelector('#booking-modal');
        const select = modal?.querySelector('#quick-service');
        if (detailServiceId && select) {
            select.value = detailServiceId;
            select.dispatchEvent(new Event('change', { bubbles: true }));
        }
        const nurse = modal?.querySelector('#quick-nurse');
        if (nurse) {
            nurse.value = detailNurseId || '';
            filterNurseOptions(nurse, select?.value || '');
        }
        openDialog(modal);
    });

    document.querySelectorAll('[data-info-open]').forEach(button => {
        button.addEventListener('click', () => {
            const modal = document.querySelector('#info-modal');
            const title = modal?.querySelector('#info-modal-title');
            const content = modal?.querySelector('[data-info-content]');
            if (!modal || !title || !content) return;
            const information = button.dataset.infoOpen === 'privacy'
                ? ['Privasi pasien', 'Informasi kesehatan yang Anda kirim melalui pesanan tersedia bagi pasien, admin, dan tenaga kesehatan yang ditugaskan. Gunakan data yang diperlukan untuk mengatur perawatan.']
                : ['Syarat layanan', 'Carevia membantu mengatur permintaan layanan homecare. Pesanan akan ditinjau admin sebelum perawat ditugaskan. Estimasi biaya dapat berubah sesuai detail layanan.'];
            title.textContent = information[0];
            content.textContent = information[1];
            openDialog(modal);
        });
    });

    const serviceCards = [...document.querySelectorAll('[data-service-card]')];
    let activeServiceFilter = 'all';
    let serviceSearchTerm = '';
    const updateServiceGrid = () => {
        let visible = 0;
        serviceCards.forEach(card => {
            const matchesFilter = activeServiceFilter === 'all' || card.dataset.category === activeServiceFilter;
            const matchesSearch = (card.dataset.search || '').includes(serviceSearchTerm);
            const show = matchesFilter && matchesSearch;
            card.classList.toggle('hidden', !show);
            visible += Number(show);
        });
        document.querySelector('[data-service-empty]')?.classList.toggle('hidden', visible > 0);
    };
    document.querySelectorAll('[data-service-filter]').forEach(button => {
        button.addEventListener('click', () => {
            activeServiceFilter = button.dataset.serviceFilter;
            document.querySelectorAll('[data-service-filter]').forEach(filter => {
                const active = filter === button;
                filter.classList.toggle('active', active);
                filter.setAttribute('aria-pressed', String(active));
            });
            updateServiceGrid();
        });
    });
    document.querySelector('[data-service-search]')?.addEventListener('input', event => {
        serviceSearchTerm = event.target.value.trim().toLocaleLowerCase('id');
        updateServiceGrid();
    });

    const nurseCards = [...document.querySelectorAll('[data-nurse-card]')];
    document.querySelector('[data-nurse-search]')?.addEventListener('input', event => {
        const query = event.target.value.trim().toLocaleLowerCase('id');
        let visible = 0;
        nurseCards.forEach(card => {
            const show = (card.dataset.search || '').includes(query);
            card.classList.toggle('hidden', !show);
            visible += Number(show);
        });
        document.querySelector('[data-nurse-empty]')?.classList.toggle('hidden', visible > 0);
    });

    const slideshows = document.querySelectorAll('[data-slideshow]');
    slideshows.forEach(slideshow => {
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
                dot.setAttribute('aria-pressed', String(i === current));
            });
        };
        const stop = () => window.clearInterval(timer);
        const start = () => {
            stop();
            if (!window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
                timer = window.setInterval(() => show(current + 1), 5200);
            }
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

    const consultationThread = document.querySelector('[data-consult-thread]');
    const addChatMessage = (message, className) => {
        if (!consultationThread) return;
        const item = document.createElement('p');
        item.className = `consult-message ${className}`;
        item.textContent = message;
        consultationThread.append(item);
        consultationThread.scrollTop = consultationThread.scrollHeight;
    };
    const consultReply = topic => {
        const replies = {
            layanan: 'Carevia menyediakan perawatan luka, fisioterapi, pendampingan lansia, pemeriksaan kesehatan, cek laboratorium di rumah, serta perawatan ibu dan bayi. Anda dapat melihat detailnya pada bagian Layanan.',
            biaya: 'Tarif awal tersedia di setiap kartu layanan. Estimasi akhir dihitung dari layanan, jumlah unit, dan opsi tambahan.',
            jadwal: 'Pilih tanggal dan waktu antara pukul 07.00–19.00. Pesanan perlu dibuat setidaknya dua jam sebelum kunjungan.',
        };
        addChatMessage(({ layanan: 'Pilih layanan', biaya: 'Informasi biaya', jadwal: 'Atur jadwal' })[topic] || topic, 'user-message');
        addChatMessage(replies[topic] || 'Terima kasih sudah menghubungi Carevia. Untuk membuat pesanan, pilih layanan dan masuk ke akun pasien.', 'assistant-message');
    };
    document.querySelectorAll('[data-consult-reply]').forEach(button => {
        button.addEventListener('click', () => consultReply(button.dataset.consultReply));
    });
    document.querySelector('[data-consult-form]')?.addEventListener('submit', event => {
        event.preventDefault();
        const input = event.currentTarget.querySelector('input');
        const message = input.value.trim();
        if (!message) return;
        addChatMessage(message, 'user-message');
        consultReplyForText(message);
        input.value = '';
    });
    function consultReplyForText(message) {
        const text = message.toLocaleLowerCase('id');
        if (text.includes('biaya') || text.includes('harga') || text.includes('tarif')) {
            addChatMessage('Tarif awal setiap perawatan tercantum pada kartu layanan. Buka detail layanan untuk membaca informasi lebih lanjut.', 'assistant-message');
        } else if (text.includes('jadwal') || text.includes('jam') || text.includes('tanggal')) {
            addChatMessage('Jadwal tersedia mulai pukul 07.00 sampai 19.00. Silakan buka Pesan Layanan untuk mengisi tanggal dan waktu yang diinginkan.', 'assistant-message');
        } else {
            addChatMessage('Terima kasih sudah bertanya. Lihat daftar layanan atau buat pesanan agar admin dapat membantu memilih perawatan yang sesuai.', 'assistant-message');
        }
    }

    document.querySelector('[data-newsletter-form]')?.addEventListener('submit', event => {
        event.preventDefault();
        event.currentTarget.reset();
        toast('Terima kasih. Formulir info kesehatan berhasil dikirim sebagai simulasi.');
    });

    document.querySelectorAll('details').forEach(item => {
        item.addEventListener('toggle', () => {
            if (!item.open || !item.closest('.faq-list')) return;
            item.closest('.faq-list').querySelectorAll('details[open]').forEach(other => {
                if (other !== item) other.open = false;
            });
        });
    });

    document.querySelectorAll('form[data-confirm]').forEach(form => form.addEventListener('submit', event => {
        if (!window.confirm(form.dataset.confirm)) event.preventDefault();
    }));

    document.querySelectorAll('[data-payment-method]').forEach(select => {
        const form = select.closest('form');
        const proof = form.querySelector('.payment-proof');
        const code = form.querySelector('.payment-code');
        const file = proof.querySelector('input[type=file]');
        const transaction = code.querySelector('input');
        const updatePaymentFields = () => {
            const method = select.value;
            proof.classList.toggle('hidden', method === 'tunai');
            code.classList.toggle('hidden', method !== 'ewallet');
            file.required = method === 'transfer';
            transaction.required = method === 'ewallet' && !file.files.length;
        };
        select.addEventListener('change', updatePaymentFields);
        file.addEventListener('change', () => {
            transaction.required = select.value === 'ewallet' && !file.files.length;
        });
        updatePaymentFields();
    });

    const bookingForm = document.querySelector('#booking-form');
    if (bookingForm) {
        const visitDate = bookingForm.querySelector('[name="tanggal_kunjungan"]');
        const startTime = bookingForm.querySelector('[name="jam_mulai"]');
        const timeZone = bookingForm.dataset.bookingTimeZone || 'Asia/Makassar';
        const openingTime = bookingForm.dataset.bookingOpening || '07:00';
        const closingTime = bookingForm.dataset.bookingClosing || '19:00';
        const localPartsAtMakassar = date => Object.fromEntries(
            new Intl.DateTimeFormat('en-GB', {
                timeZone,
                year: 'numeric',
                month: '2-digit',
                day: '2-digit',
                hour: '2-digit',
                minute: '2-digit',
                hourCycle: 'h23',
            }).formatToParts(date)
                .filter(part => part.type !== 'literal')
                .map(part => [part.type, part.value])
        );
        const nextAvailableVisitSlot = () => {
            const parts = localPartsAtMakassar(new Date(Date.now() + 2 * 60 * 60 * 1000 + 5 * 60 * 1000));
            const date = `${parts.year}-${parts.month}-${parts.day}`;
            let time = `${parts.hour}:${parts.minute}`;

            if (time < openingTime) time = openingTime;
            if (time > closingTime) {
                const tomorrow = new Date(Date.UTC(Number(parts.year), Number(parts.month) - 1, Number(parts.day) + 1));
                const tomorrowParts = localPartsAtMakassar(tomorrow);
                return { date: `${tomorrowParts.year}-${tomorrowParts.month}-${tomorrowParts.day}`, time: openingTime };
            }

            return { date, time };
        };
        const updateVisitTimeLimits = () => {
            const earliest = nextAvailableVisitSlot();
            visitDate.min = earliest.date;
            if (!visitDate.value || visitDate.value < earliest.date) visitDate.value = earliest.date;

            const minTime = visitDate.value === earliest.date ? earliest.time : openingTime;
            startTime.min = minTime;
            startTime.max = closingTime;
            if (!startTime.value || startTime.value < minTime || startTime.value > closingTime) {
                startTime.value = minTime;
            }
        };
        visitDate.addEventListener('change', updateVisitTimeLimits);
        startTime.addEventListener('focus', updateVisitTimeLimits);
        updateVisitTimeLimits();
        window.setInterval(updateVisitTimeLimits, 60 * 1000);

        const service = bookingForm.querySelector('#booking-service');
        const nurse = bookingForm.querySelector('#booking-nurse');
        const units = bookingForm.querySelector('#booking-units');
        const extra = bookingForm.querySelector('#booking-extra');
        const optionLabel = bookingForm.querySelector('#option-label');
        const serviceDescription = bookingForm.querySelector('#service-description');
        const fields = {
            service: document.querySelector('#summary-service'),
            description: document.querySelector('#summary-description'),
            base: document.querySelector('#summary-base'),
            units: document.querySelector('#summary-units'),
            adjustment: document.querySelector('#summary-adjustment'),
            total: document.querySelector('#summary-total'),
            adjustmentRow: document.querySelector('#summary-adjustment-row'),
            unitLabels: document.querySelectorAll('.unit-label'),
        };
        const updateEstimate = () => {
            const option = service.options[service.selectedIndex];
            if (!option) return;
            filterNurseOptions(nurse, option.value);
            const type = option.dataset.type;
            const tariff = Number(option.dataset.tariff || 0);
            const addition = Number(option.dataset.extra || 0);
            const minimum = Number(option.dataset.min || 1);
            const discountMinimum = Number(option.dataset.discountMin || 0);
            const discountPercent = Number(option.dataset.discount || 0);
            const unitName = {
                perawatan_luka: 'kunjungan',
                fisioterapi: 'sesi',
                pendampingan_lansia: 'jam',
                pemeriksaan_rutin: 'paket',
                ibu_bayi: 'kunjungan',
            }[type] || 'unit';

            units.min = minimum;
            if (Number(units.value) < minimum) units.value = minimum;
            const amount = Math.max(minimum, Number(units.value || minimum));
            const supportsExtra = ['perawatan_luka', 'pemeriksaan_rutin'].includes(type);
            extra.checked = supportsExtra && extra.checked;
            extra.disabled = !supportsExtra;
            optionLabel.textContent = type === 'perawatan_luka'
                ? 'Luka kategori berat'
                : type === 'pemeriksaan_rutin'
                    ? 'Paket pemeriksaan lengkap'
                    : 'Tidak ada biaya tambahan untuk layanan ini';
            bookingForm.querySelector('.check-field').classList.toggle('muted', !supportsExtra);

            const packageOnly = type === 'pemeriksaan_rutin';
            units.readOnly = packageOnly;
            units.value = packageOnly ? 1 : amount;
            const lineCount = packageOnly ? 1 : amount;
            const base = tariff * lineCount;
            const surcharge = supportsExtra && extra.checked ? addition : 0;
            const discount = type === 'fisioterapi'
                && discountMinimum > 0
                && amount >= discountMinimum
                ? base * discountPercent / 100
                : 0;
            const total = Math.max(0, base + surcharge - discount);

            fields.service.textContent = option.text.split(' · ')[0];
            fields.description.textContent = option.dataset.description || 'Layanan homecare profesional dengan jadwal kunjungan teratur.';
            fields.base.textContent = currency(base);
            fields.units.textContent = packageOnly ? '1 paket' : `${amount} ${unitName}`;
            fields.unitLabels.forEach(label => { label.textContent = unitName; });
            fields.adjustmentRow.classList.toggle('hidden', surcharge === 0 && discount === 0);
            fields.adjustment.textContent = surcharge ? `+ ${currency(surcharge)}` : `− ${currency(discount)}`;
            fields.total.textContent = currency(total);
            serviceDescription.textContent = `Tarif ${currency(tariff)} per ${unitName}${minimum > 1 ? ` · minimal ${minimum} ${unitName}` : ''}${type === 'fisioterapi' ? ` · diskon ${discountPercent}% mulai ${discountMinimum} sesi` : ''}`;
        };
        service.addEventListener('change', updateEstimate);
        units.addEventListener('input', updateEstimate);
        extra.addEventListener('change', updateEstimate);
        updateEstimate();
    }

    const sections = [...document.querySelectorAll('main.landing section[id]')];
    if ('IntersectionObserver' in window && sections.length) {
        const observer = new IntersectionObserver(entries => {
            entries.forEach(entry => {
                if (!entry.isIntersecting) return;
                const id = entry.target.id;
                document.querySelectorAll('[data-nav-link]').forEach(link => {
                    const active = new URL(link.href).hash === `#${id}`;
                    link.classList.toggle('is-current', active);
                });
            });
        }, { rootMargin: '-35% 0px -55% 0px' });
        sections.forEach(section => observer.observe(section));
    }

    const publicLanding = document.querySelector('.guest-body main.landing');
    const prefersReducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    if (publicLanding && window.gsap && window.ScrollTrigger && !prefersReducedMotion) {
        const { gsap, ScrollTrigger } = window;
        gsap.registerPlugin(ScrollTrigger);

        const heroCopy = publicLanding.querySelector('.hero-copy');
        const heroArt = publicLanding.querySelector('.hero-art');
        if (heroCopy && heroArt) {
            gsap.timeline({ defaults: { duration: 0.7, ease: 'power3.out' } })
                .from(heroCopy.querySelector('.eyebrow'), { opacity: 0, y: 18 })
                .from(heroCopy.querySelector('h1'), { opacity: 0, y: 24 }, '-=0.48')
                .from(heroCopy.querySelector('.hero-description'), { opacity: 0, y: 18 }, '-=0.45')
                .from(heroCopy.querySelectorAll('.hero-actions .button'), { opacity: 0, y: 16, stagger: 0.1 }, '-=0.42')
                .from(heroCopy.querySelectorAll('.hero-metrics > div'), { opacity: 0, y: 14, stagger: 0.08 }, '-=0.42')
                .from(heroArt, { opacity: 0, scale: 0.97, y: 20, duration: 0.9 }, '-=1.05');
        }

        const revealGroups = [
            ['#layanan', '.section-heading, .catalog-toolbar, .landing-service-card, .catalog-note'],
            ['#keunggulan', '.why-heading, .why-point, .why-photo-wrap'],
            ['#tenaga-medis', '.section-heading, .landing-nurse-card, .empty-team-state, .catalog-note'],
            ['#cara-kerja', '.section-heading, .step-card, .care-network-note'],
            ['#galeri-layanan', '.section-heading, .care-photo-card'],
            ['#faq', '.faq-intro, .faq-list details'],
            ['#tentang', '.landing-cta > *'],
        ];

        revealGroups.forEach(([sectionSelector, itemSelector]) => {
            const section = publicLanding.querySelector(sectionSelector);
            if (!section) return;

            const items = [...section.querySelectorAll(itemSelector)];
            if (!items.length) return;

            gsap.from(items, {
                opacity: 0,
                y: 26,
                duration: 0.65,
                ease: 'power2.out',
                stagger: 0.08,
                clearProps: 'transform,opacity',
                scrollTrigger: {
                    trigger: section,
                    start: 'top 82%',
                    once: true,
                },
            });
        });

        if (heroArt) {
            gsap.to(heroArt, {
                yPercent: 6,
                ease: 'none',
                scrollTrigger: {
                    trigger: publicLanding.querySelector('.hero-section'),
                    start: 'top top',
                    end: 'bottom top',
                    scrub: 0.6,
                },
            });
        }
    }
})();
