document.addEventListener('DOMContentLoaded', () => {
    const header = document.getElementById('siteHeader');
    const toggle = document.getElementById('navToggle');
    const nav = document.getElementById('siteNav');

    const backToTop = document.getElementById('backToTop');
    const updateBackToTop = () => {
        const y = window.scrollY;
        header?.classList.toggle('scrolled', y > 12);
        if (backToTop) {
            backToTop.classList.toggle('is-visible', y > 280);
            const max = document.documentElement.scrollHeight - window.innerHeight;
            const progress = max > 0 ? Math.min(y / max, 1) : 0;
            backToTop.style.setProperty('--progress', progress.toFixed(3));
        }
    };
    window.addEventListener('scroll', updateBackToTop, { passive: true });
    updateBackToTop();
    backToTop?.addEventListener('click', () => {
        const reduce = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
        window.scrollTo({ top: 0, behavior: reduce ? 'auto' : 'smooth' });
    });

    const backdrop = document.getElementById('navBackdrop');
    const setNavOpen = (open) => {
        nav?.classList.toggle('open', open);
        document.body.classList.toggle('nav-open', open);
        backdrop?.classList.toggle('is-open', open);
        toggle?.setAttribute('aria-expanded', open ? 'true' : 'false');
        toggle?.setAttribute('aria-label', open ? 'Close menu' : 'Open menu');
    };
    toggle?.addEventListener('click', () => setNavOpen(!nav?.classList.contains('open')));
    backdrop?.addEventListener('click', () => setNavOpen(false));
    nav?.querySelectorAll('a').forEach((link) => {
        link.addEventListener('click', () => setNavOpen(false));
    });
    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape') setNavOpen(false);
    });
    window.addEventListener('resize', () => {
        if (window.innerWidth > 960) setNavOpen(false);
    });

    const counters = document.querySelectorAll('.count');
    if (counters.length) {
        const run = (el) => {
            const target = Number(el.dataset.count || 0);
            const start = performance.now();
            const duration = 1400;
            const tick = (now) => {
                const p = Math.min((now - start) / duration, 1);
                el.textContent = Math.floor(target * p).toLocaleString('en-IN');
                if (p < 1) requestAnimationFrame(tick);
                else el.textContent = target.toLocaleString('en-IN') + '+';
            };
            requestAnimationFrame(tick);
        };
        const io = new IntersectionObserver((entries) => {
            entries.forEach((entry) => {
                if (entry.isIntersecting) {
                    run(entry.target);
                    io.unobserve(entry.target);
                }
            });
        }, { threshold: 0.4 });
        counters.forEach((c) => io.observe(c));
    }

    const lightbox = document.getElementById('lightbox');
    const lightboxImg = lightbox?.querySelector('img');
    document.querySelectorAll('[data-lightbox]').forEach((link) => {
        link.addEventListener('click', (e) => {
            e.preventDefault();
            if (!lightbox || !lightboxImg) return;
            lightboxImg.src = link.getAttribute('href');
            lightbox.classList.add('open');
        });
    });
    document.getElementById('lightboxClose')?.addEventListener('click', () => {
        lightbox?.classList.remove('open');
    });
    lightbox?.addEventListener('click', (e) => {
        if (e.target === lightbox) lightbox.classList.remove('open');
    });

    const bindCardSlider = (slider, cardSelector) => {
        const track = slider.querySelector('.testimonial-track');
        const prevBtn = slider.querySelector('.testimonial-nav.prev');
        const nextBtn = slider.querySelector('.testimonial-nav.next');
        if (!track || !prevBtn || !nextBtn) return;

        const cardStep = () => {
            const card = track.querySelector(cardSelector);
            if (!card) return 0;
            const gap = parseFloat(getComputedStyle(track).gap) || 24;
            return card.getBoundingClientRect().width + gap;
        };
        const updateNav = () => {
            const max = track.scrollWidth - track.clientWidth - 4;
            const canScroll = max > 0;
            slider.classList.toggle('is-overflow', canScroll);
            prevBtn.disabled = !canScroll || track.scrollLeft <= 4;
            nextBtn.disabled = !canScroll || track.scrollLeft >= max;
        };
        const scrollByCards = (dir) => {
            track.scrollBy({ left: dir * cardStep(), behavior: 'smooth' });
        };

        prevBtn.addEventListener('click', () => scrollByCards(-1));
        nextBtn.addEventListener('click', () => scrollByCards(1));
        track.addEventListener('scroll', updateNav, { passive: true });
        window.addEventListener('resize', updateNav);
        updateNav();

        let dragging = false;
        let startX = 0;
        let startScroll = 0;

        track.addEventListener('pointerdown', (e) => {
            if (e.pointerType === 'touch') return;
            dragging = true;
            startX = e.clientX;
            startScroll = track.scrollLeft;
            track.classList.add('is-dragging');
            track.setPointerCapture(e.pointerId);
        });
        track.addEventListener('pointermove', (e) => {
            if (!dragging) return;
            track.scrollLeft = startScroll - (e.clientX - startX);
        });
        const endDrag = () => {
            if (!dragging) return;
            dragging = false;
            track.classList.remove('is-dragging');
            const step = cardStep();
            if (!step) return;
            const index = Math.round(track.scrollLeft / step);
            track.scrollTo({ left: index * step, behavior: 'smooth' });
        };
        track.addEventListener('pointerup', endDrag);
        track.addEventListener('pointercancel', endDrag);
    };

    const testimonialSlider = document.querySelector('.testimonial-slider.is-slider');
    if (testimonialSlider) bindCardSlider(testimonialSlider, '.testimonial-card');

    const aadharInput = document.getElementById('aadharInput');
    const aadharAddBtn = document.getElementById('aadharAddBtn');
    const aadharList = document.getElementById('aadharList');
    if (aadharInput && aadharAddBtn && aadharList) {
        const maxFiles = 5;
        const maxBytes = 8 * 1024 * 1024;
        let selected = [];
        const syncInput = () => {
            const dt = new DataTransfer();
            selected.forEach((file) => dt.items.add(file));
            aadharInput.files = dt.files;
            aadharList.hidden = selected.length === 0;
            aadharList.innerHTML = selected.map((file, i) =>
                '<li><span>' + file.name + '</span><button type="button" data-index="' + i + '" aria-label="Remove file">&times;</button></li>'
            ).join('');
        };
        aadharAddBtn.addEventListener('click', () => aadharInput.click());
        aadharInput.addEventListener('change', () => {
            Array.from(aadharInput.files || []).forEach((file) => {
                if (selected.length >= maxFiles) return;
                if (!file.type.startsWith('image/') || file.size > maxBytes) return;
                selected.push(file);
            });
            syncInput();
        });
        aadharList.addEventListener('click', (e) => {
            const btn = e.target.closest('button[data-index]');
            if (!btn) return;
            selected.splice(Number(btn.dataset.index), 1);
            syncInput();
        });
    }

    const resumeInput = document.getElementById('resumeInput');
    const resumeAddBtn = document.getElementById('resumeAddBtn');
    const resumeName = document.getElementById('resumeName');
    if (resumeInput && resumeAddBtn && resumeName) {
        resumeAddBtn.addEventListener('click', () => resumeInput.click());
        resumeInput.addEventListener('change', () => {
            const file = resumeInput.files?.[0];
            resumeName.hidden = !file;
            resumeName.textContent = file ? file.name : '';
        });
    }

    const jobSelect = document.getElementById('jobProfileSelect');
    const setJobSelection = (slug) => {
        if (!jobSelect || !slug) return;
        jobSelect.value = slug;
        document.querySelectorAll('.career-open-item, .career-job-card').forEach((card) => {
            card.classList.toggle('is-selected', card.dataset.job === slug);
        });
    };
    document.querySelectorAll('[data-job]').forEach((el) => {
        el.addEventListener('click', () => {
            const slug = el.dataset.job;
            setJobSelection(slug);
            jobSelect?.focus();
        });
    });

    const careerModal = document.getElementById('careerSuccessModal');
    const closeCareerModal = () => careerModal?.classList.remove('open');
    careerModal?.querySelectorAll('[data-close-modal]').forEach((el) => {
        el.addEventListener('click', closeCareerModal);
    });
    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape') closeCareerModal();
    });

    const cursorRoot = document.getElementById('siteCursor');
    const canHover = window.matchMedia('(hover: hover) and (pointer: fine)');
    if (cursorRoot && canHover.matches) {
        const ring = cursorRoot.querySelector('.site-cursor-ring');
        const dot = cursorRoot.querySelector('.site-cursor-dot');
        let clickTimer = 0;

        const isTextField = (el) => {
            const field = el.closest('input, textarea, [contenteditable="true"]');
            if (!field) return false;
            if (field.matches('input')) {
                const type = (field.type || 'text').toLowerCase();
                return !['button', 'submit', 'reset', 'checkbox', 'radio', 'file', 'color', 'range', 'hidden'].includes(type);
            }
            return true;
        };

        const place = (x, y) => {
            const pos = 'translate3d(' + x + 'px,' + y + 'px,0)';
            dot.style.transform = pos;
            ring.style.transform = pos;
        };

        document.addEventListener('mousemove', (e) => {
            cursorRoot.classList.add('is-on');
            cursorRoot.classList.toggle('is-text', isTextField(e.target));
            place(e.clientX, e.clientY);
        }, { passive: true });
        document.addEventListener('mousedown', (e) => {
            if (e.button !== 0) return;
            clearTimeout(clickTimer);
            place(e.clientX, e.clientY);
            cursorRoot.classList.add('is-click');
        });
        document.addEventListener('mouseup', () => {
            clickTimer = window.setTimeout(() => {
                cursorRoot.classList.remove('is-click');
            }, 220);
        });
        document.documentElement.addEventListener('mouseleave', () => {
            cursorRoot.classList.remove('is-on');
            cursorRoot.classList.remove('is-click');
        });
    }
});
