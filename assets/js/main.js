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
        if (window.innerWidth > 1100) setNavOpen(false);
    });

    const celebrateReveal = document.querySelector('.celebrate-reveal');
    if (celebrateReveal && !window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
        const wrapCelebrateWords = (el, startIndex) => {
            let index = startIndex;
            const parts = (el.textContent || '').trim().split(/(\s+)/);
            el.textContent = '';
            parts.forEach((part) => {
                if (!part) return;
                if (/^\s+$/.test(part)) {
                    el.appendChild(document.createTextNode(part));
                    return;
                }
                const span = document.createElement('span');
                span.className = 'celebrate-word';
                span.style.setProperty('--reveal-i', String(index));
                span.textContent = part;
                el.appendChild(span);
                index += 1;
            });
            return index;
        };

        let revealIndex = 0;
        const celebrateEyebrow = celebrateReveal.querySelector('.eyebrow.celebrate-piece');
        if (celebrateEyebrow) {
            celebrateEyebrow.style.setProperty('--reveal-i', String(revealIndex));
            revealIndex += 1;
        }
        const celebrateHeading = celebrateReveal.querySelector('#celebrate-kids-heading');
        const celebrateBody = celebrateReveal.querySelector('.celebrate-body');
        if (celebrateHeading) revealIndex = wrapCelebrateWords(celebrateHeading, revealIndex);
        if (celebrateBody) revealIndex = wrapCelebrateWords(celebrateBody, revealIndex);
        const celebrateCta = celebrateReveal.querySelector('.btn-celebrate');
        if (celebrateCta) celebrateCta.style.setProperty('--reveal-i', String(revealIndex));

        celebrateReveal.classList.add('is-ready');

        const celebrateIo = new IntersectionObserver((entries) => {
            entries.forEach((entry) => {
                if (!entry.isIntersecting) return;
                celebrateReveal.classList.add('is-in-view');
                celebrateIo.unobserve(entry.target);
            });
        }, { threshold: 0.35 });
        celebrateIo.observe(celebrateReveal.closest('.celebrate-kids') || celebrateReveal);
    }

    const celebrateCopy = document.querySelector('.celebrate-kids .celebrate-copy');
    const celebrateFit = celebrateCopy?.querySelector('.celebrate-fit');
    const celebrateImg = document.querySelector('.celebrate-kids .celebrate-stage-bg');
    const fitCelebrateCopy = () => {
        if (!celebrateCopy || !celebrateFit) return;
        celebrateFit.style.transform = 'none';
        const availW = celebrateCopy.clientWidth;
        const availH = celebrateCopy.clientHeight;
        const needW = celebrateFit.scrollWidth;
        const needH = celebrateFit.scrollHeight;
        if (availW < 8 || availH < 8 || !needW || !needH) return;
        const scale = Math.min(1, (availW - 2) / needW, (availH - 2) / needH);
        celebrateFit.style.transform = scale < 0.992 ? `scale(${scale.toFixed(4)})` : 'none';
    };
    fitCelebrateCopy();
    celebrateImg?.addEventListener('load', fitCelebrateCopy);
    window.addEventListener('resize', fitCelebrateCopy);
    document.fonts?.ready?.then(fitCelebrateCopy);
    if (window.ResizeObserver && celebrateCopy) {
        const celebrateFitObserver = new ResizeObserver(fitCelebrateCopy);
        celebrateFitObserver.observe(celebrateCopy);
    }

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

    const timelineShell = document.querySelector('.timeline-shell');
    const timelineItems = timelineShell?.querySelectorAll('.timeline-item');
    const historyHighlights = document.querySelector('.history-highlights');
    const reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

    const timelineList = document.getElementById('journeyTimeline');

    if (timelineShell && timelineItems?.length && timelineList) {
        const timelineMq = window.matchMedia('(min-width: 769px)');
        const gap = () => {
            const fromShell = getComputedStyle(timelineShell).getPropertyValue('--timeline-stack-gap').trim();
            const fromList = getComputedStyle(timelineList).getPropertyValue('--timeline-stack-gap').trim();
            const raw = fromList || fromShell;
            const parsed = parseFloat(raw);
            return Number.isFinite(parsed) ? parsed : 40;
        };

        const layoutTimelineStack = () => {
            const stackGap = gap();
            if (!timelineMq.matches) {
                timelineList.style.height = '';
                timelineItems.forEach((item) => {
                    item.style.top = '';
                });
                return;
            }

            const leftItems = [...timelineItems].filter((item) => item.classList.contains('timeline-item--left'));
            const rightItems = [...timelineItems].filter((item) => item.classList.contains('timeline-item--right'));
            const laneClear = Math.max(16, Math.round(stackGap * 0.28));

            let leftY = 0;
            leftItems.forEach((item, index) => {
                item.style.top = `${leftY}px`;
                const rightBetween = rightItems[index];
                if (rightBetween && index < leftItems.length - 1) {
                    leftY += item.offsetHeight + stackGap + rightBetween.offsetHeight + stackGap;
                } else {
                    leftY += item.offsetHeight;
                }
            });

            rightItems.forEach((item, index) => {
                const above = leftItems[index];
                const below = leftItems[index + 1];
                if (above && below) {
                    const slotTop = above.offsetTop + above.offsetHeight;
                    const slotBottom = below.offsetTop;
                    const mid = (slotTop + slotBottom) / 2;
                    let top = mid - item.offsetHeight / 2;
                    const minTop = slotTop + laneClear;
                    const maxTop = slotBottom - item.offsetHeight - laneClear;
                    if (maxTop >= minTop) top = Math.min(Math.max(top, minTop), maxTop);
                    item.style.top = `${top}px`;
                } else if (above) {
                    item.style.top = `${above.offsetTop + above.offsetHeight + stackGap}px`;
                } else {
                    item.style.top = '0px';
                }
            });

            let maxBottom = 0;
            timelineItems.forEach((item) => {
                maxBottom = Math.max(maxBottom, item.offsetTop + item.offsetHeight);
            });
            timelineList.style.height = `${Math.ceil(maxBottom)}px`;
        };

        const updateTimelineLine = () => {
            layoutTimelineStack();
            const rect = timelineShell.getBoundingClientRect();
            const vh = window.innerHeight;
            const start = vh * 0.82;
            const travelled = start - rect.top;
            const span = Math.max(rect.height - vh * 0.25, 1);
            const progress = Math.max(0, Math.min(1, travelled / span));
            timelineShell.style.setProperty('--timeline-line-progress', progress.toFixed(3));
        };

        if (reduceMotion) {
            timelineItems.forEach((item) => item.classList.add('is-visible'));
            timelineShell.style.setProperty('--timeline-line-progress', '1');
            layoutTimelineStack();
        } else {
            const itemIo = new IntersectionObserver((entries) => {
                entries.forEach((entry) => {
                    if (!entry.isIntersecting) return;
                    entry.target.classList.add('is-visible');
                    itemIo.unobserve(entry.target);
                });
            }, { rootMargin: '0px 0px -12% 0px', threshold: 0.2 });

            timelineItems.forEach((item) => itemIo.observe(item));

            window.addEventListener('scroll', updateTimelineLine, { passive: true });
            window.addEventListener('resize', updateTimelineLine);
            timelineMq.addEventListener('change', updateTimelineLine);
            if (window.ResizeObserver) {
                const timelineRo = new ResizeObserver(() => updateTimelineLine());
                timelineItems.forEach((item) => timelineRo.observe(item));
            }
            document.fonts?.ready?.then(updateTimelineLine);
            updateTimelineLine();
        }
    }

    if (historyHighlights) {
        if (reduceMotion) {
            historyHighlights.classList.add('is-visible');
        } else {
            historyHighlights.classList.add('is-animated');
            const highlightsIo = new IntersectionObserver((entries) => {
                entries.forEach((entry) => {
                    if (!entry.isIntersecting) return;
                    historyHighlights.classList.add('is-visible');
                    highlightsIo.unobserve(entry.target);
                });
            }, { threshold: 0.35 });
            highlightsIo.observe(historyHighlights);
        }
    }

    const donationGiveCards = document.querySelector('.donation-give-cards');
    if (donationGiveCards) {
        if (reduceMotion) {
            donationGiveCards.classList.add('is-visible');
        } else {
            donationGiveCards.classList.add('is-animated');
            const donationCardsIo = new IntersectionObserver((entries) => {
                entries.forEach((entry) => {
                    if (!entry.isIntersecting) return;
                    donationGiveCards.classList.add('is-visible');
                    donationCardsIo.unobserve(entry.target);
                });
            }, { threshold: 0.25 });
            donationCardsIo.observe(donationGiveCards);
        }
    }

    // Gallery: fill each row edge to edge while every photo keeps its own shape.
    document.querySelectorAll('[data-gallery-layout]').forEach((grid) => {
        const items = Array.from(grid.querySelectorAll('.gallery-item'));
        if (!items.length) return;
        const clampRatio = (r) => Math.min(3.5, Math.max(0.5, r));
        const ratios = items.map((item) => parseFloat(item.style.getPropertyValue('--ratio')) || 1.5);
        let lastWidth = 0;
        let frame = 0;

        const layout = () => {
            frame = 0;
            const style = getComputedStyle(grid);
            const width = grid.getBoundingClientRect().width;
            const target = parseFloat(style.getPropertyValue('--gallery-row'));
            if (!width || !target) return;
            const gap = parseFloat(style.columnGap) || 0;
            lastWidth = width;
            grid.classList.add('is-laid-out');

            const rowHeight = (sum, count) => (width - gap * (count - 1)) / sum;
            const isPhone = width < 560;
            let start = 0;
            while (start < items.length) {
                let end = start;
                let sum = 0;
                let height = 0;
                if (isPhone) {
                    // Phones: a wide photo fills the row; square and tall photos pair up.
                    end = start + 1;
                    sum = ratios[start];
                    if (sum < 1.2 && end < items.length && ratios[end] < 1.2) {
                        sum += ratios[end];
                        end += 1;
                    }
                    height = Math.min(rowHeight(sum, end - start), width * 1.1);
                } else {
                    while (end < items.length) {
                        sum += ratios[end];
                        end += 1;
                        height = rowHeight(sum, end - start);
                        if (height <= target) {
                            // Stop one photo early when that lands closer to the target height.
                            if (end - start > 1) {
                                const prevSum = sum - ratios[end - 1];
                                const prevHeight = rowHeight(prevSum, end - start - 1);
                                if (prevHeight <= target * 1.6 && prevHeight / target < target / height) {
                                    end -= 1;
                                    sum = prevSum;
                                    height = prevHeight;
                                }
                            }
                            break;
                        }
                    }
                    if (end === items.length && height > target * 1.35) height = target;
                    height = Math.min(height, target * 1.8);
                }
                for (let i = start; i < end; i += 1) {
                    // Round down so sub-pixel sums never push the last photo to a new row.
                    items[i].style.width = Math.floor(ratios[i] * height * 100) / 100 + 'px';
                }
                start = end;
            }
        };
        const schedule = () => {
            if (!frame) frame = requestAnimationFrame(layout);
        };

        items.forEach((item, i) => {
            const img = item.querySelector('img');
            if (!img) return;
            const measure = () => {
                if (!img.naturalWidth || !img.naturalHeight) return;
                ratios[i] = clampRatio(img.naturalWidth / img.naturalHeight);
                item.style.setProperty('--ratio', ratios[i].toFixed(4));
                schedule();
            };
            img.addEventListener('load', measure);
            if (img.complete) measure();
        });

        if ('ResizeObserver' in window) {
            new ResizeObserver(() => {
                if (Math.abs(grid.getBoundingClientRect().width - lastWidth) > 0.5) schedule();
            }).observe(grid);
        } else {
            window.addEventListener('resize', schedule);
        }
        layout();
    });

    const lightbox = document.getElementById('lightbox');
    const lightboxImg = lightbox?.querySelector('img');
    document.querySelectorAll('[data-lightbox]').forEach((link) => {
        link.addEventListener('click', (e) => {
            e.preventDefault();
            if (!lightbox || !lightboxImg) return;
            lightboxImg.src = link.getAttribute('href');
            const thumbAlt = link.querySelector('img')?.getAttribute('alt')?.trim();
            lightboxImg.alt = thumbAlt || 'Enlarged gallery photo';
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

        const cards = [...track.querySelectorAll(cardSelector)];
        if (cards.length < 2) return;

        const speed = 35; // auto-slide speed in pixels per second
        const resumeDelay = 1500;
        const glideDuration = 600;

        // Copies on both sides let the track loop seamlessly in either direction.
        const makeCopies = () => {
            const fragment = document.createDocumentFragment();
            cards.forEach((card) => {
                const copy = card.cloneNode(true);
                copy.setAttribute('aria-hidden', 'true');
                copy.querySelectorAll('[id]').forEach((el) => el.removeAttribute('id'));
                copy.querySelectorAll('a, button, input, select, textarea, [tabindex]').forEach((el) => {
                    el.setAttribute('tabindex', '-1');
                });
                fragment.appendChild(copy);
            });
            return fragment;
        };
        track.prepend(makeCopies());
        track.append(makeCopies());
        track.classList.add('is-auto');
        slider.classList.add('is-overflow');

        let loopWidth = 0;
        let step = 0;
        let pos = 0;
        let applied = 0;
        let glide = null;
        let holdUntil = 0;
        let hovering = false;
        let focused = false;
        let touching = false;
        let dragging = false;
        let inView = true;
        let lastFrame = 0;
        let startX = 0;
        let startScroll = 0;

        const hold = () => { holdUntil = performance.now() + resumeDelay; };

        const apply = () => {
            if (loopWidth > 0) {
                const shift = Math.floor((pos - loopWidth) / loopWidth) * loopWidth;
                if (shift) {
                    pos -= shift;
                    startScroll -= shift;
                    if (glide) {
                        glide.from -= shift;
                        glide.to -= shift;
                    }
                }
            }
            track.scrollLeft = pos;
            applied = track.scrollLeft;
        };

        const measure = () => {
            const first = track.children[0].getBoundingClientRect().left;
            const width = cards[0].getBoundingClientRect().left - first;
            if (width <= 0 || Math.abs(width - loopWidth) < 0.5) return;
            const progress = loopWidth > 0 ? (pos - loopWidth) / loopWidth : 0;
            loopWidth = width;
            step = width / cards.length;
            glide = null;
            pos = loopWidth * (1 + progress);
            apply();
        };

        // Pick up movement that came from touch swipes, trackpads or the keyboard.
        const syncExternal = () => {
            if (Math.abs(track.scrollLeft - applied) <= 1.5) return;
            pos = track.scrollLeft;
            glide = null;
            hold();
            apply();
        };

        const scrollByCards = (dir) => {
            if (!step) return;
            syncExternal();
            const base = (glide ? glide.to : pos) / step;
            const index = dir > 0 ? Math.floor(base + 0.05) + 1 : Math.ceil(base - 0.05) - 1;
            glide = { from: pos, to: index * step, start: performance.now() };
        };

        const tick = (now) => {
            const dt = lastFrame ? Math.min(now - lastFrame, 100) : 0;
            lastFrame = now;
            syncExternal();

            if (glide) {
                const t = Math.min(Math.max((now - glide.start) / glideDuration, 0), 1);
                const eased = t < 0.5 ? 4 * t * t * t : 1 - Math.pow(-2 * t + 2, 3) / 2;
                pos = glide.from + (glide.to - glide.from) * eased;
                if (t === 1) {
                    glide = null;
                    hold();
                }
                apply();
            } else if (inView && !hovering && !focused && !touching && !dragging && now >= holdUntil) {
                pos += (speed * dt) / 1000;
                apply();
            }
            requestAnimationFrame(tick);
        };

        prevBtn.addEventListener('click', () => scrollByCards(-1));
        nextBtn.addEventListener('click', () => scrollByCards(1));
        track.addEventListener('scroll', syncExternal, { passive: true });
        window.addEventListener('resize', measure);
        if (window.ResizeObserver) new ResizeObserver(measure).observe(track);

        new IntersectionObserver((entries) => {
            inView = entries[entries.length - 1].isIntersecting;
        }).observe(track);

        track.addEventListener('pointerenter', (e) => {
            if (e.pointerType === 'mouse') hovering = true;
        });
        track.addEventListener('pointerleave', (e) => {
            if (e.pointerType === 'mouse') hovering = false;
        });
        track.addEventListener('focusin', (e) => {
            focused = e.target !== track && e.target.matches(':focus-visible');
        });
        track.addEventListener('focusout', () => { focused = false; });

        track.addEventListener('touchstart', () => {
            touching = true;
            glide = null;
        }, { passive: true });
        const endTouch = () => {
            touching = false;
            hold();
        };
        track.addEventListener('touchend', endTouch, { passive: true });
        track.addEventListener('touchcancel', endTouch, { passive: true });

        track.addEventListener('dragstart', (e) => e.preventDefault());
        track.addEventListener('pointerdown', (e) => {
            if (e.pointerType === 'touch' || e.button !== 0) return;
            if (e.target.closest('.testimonial-card.has-more')) return;
            syncExternal();
            dragging = true;
            glide = null;
            startX = e.clientX;
            startScroll = pos;
            track.classList.add('is-dragging');
            if (!e.target.closest('a, button')) track.setPointerCapture(e.pointerId);
        });
        const endDrag = () => {
            if (!dragging) return;
            dragging = false;
            track.classList.remove('is-dragging');
            hold();
        };
        track.addEventListener('pointermove', (e) => {
            if (!dragging) return;
            if (e.buttons === 0) {
                endDrag();
                return;
            }
            pos = startScroll - (e.clientX - startX);
            apply();
        });
        track.addEventListener('lostpointercapture', endDrag);
        window.addEventListener('pointerup', endDrag);
        window.addEventListener('pointercancel', endDrag);

        measure();
        requestAnimationFrame(tick);
    };

    const testimonialSlider = document.querySelector('.testimonial-slider.is-slider');
    if (testimonialSlider) bindCardSlider(testimonialSlider, '.testimonial-card');

    const testimonialsSection = document.querySelector('.testimonials');
    if (testimonialsSection) {
        const setTestimonialExpanded = (card, expanded) => {
            const body = card.querySelector('.testimonial-body.has-more');
            const moreBtn = body?.querySelector('.testimonial-more');
            const excerpt = body?.querySelector('.testimonial-excerpt');
            const full = body?.querySelector('.testimonial-full');
            if (!moreBtn || !excerpt || !full) return;
            moreBtn.setAttribute('aria-expanded', expanded ? 'true' : 'false');
            moreBtn.textContent = expanded ? 'Read less' : 'Read more';
            excerpt.hidden = expanded;
            full.hidden = !expanded;
        };
        const toggleTestimonialMore = (card) => {
            if (!card?.classList.contains('has-more')) return;
            const body = card.querySelector('.testimonial-body.has-more');
            const moreBtn = body?.querySelector('.testimonial-more');
            if (!moreBtn) return;
            const expanded = moreBtn.getAttribute('aria-expanded') === 'true';
            const next = !expanded;
            const testimonialId = card.dataset.testimonialId;
            const cards = testimonialId
                ? testimonialsSection.querySelectorAll(`.testimonial-card.has-more[data-testimonial-id="${testimonialId}"]`)
                : [card];
            cards.forEach((item) => setTestimonialExpanded(item, next));
        };

        let expandTap = null;
        const clearExpandTap = () => { expandTap = null; };
        const markExpandTapMoved = (event) => {
            if (!expandTap || event.pointerId !== expandTap.pointerId || expandTap.cancelled) return;
            const dx = event.clientX - expandTap.x;
            const dy = event.clientY - expandTap.y;
            if ((dx * dx) + (dy * dy) > 144) expandTap.cancelled = true;
        };

        testimonialsSection.addEventListener('pointerdown', (event) => {
            if (event.button !== 0 && event.pointerType === 'mouse') {
                clearExpandTap();
                return;
            }
            const card = event.target.closest('.testimonial-card.has-more');
            if (!card || !testimonialsSection.contains(card)) {
                clearExpandTap();
                return;
            }
            expandTap = {
                pointerId: event.pointerId,
                x: event.clientX,
                y: event.clientY,
                card,
                cancelled: false,
            };
        });

        testimonialsSection.addEventListener('pointermove', markExpandTapMoved);
        testimonialsSection.addEventListener('pointercancel', clearExpandTap);

        testimonialsSection.addEventListener('click', (event) => {
            const card = event.target.closest('.testimonial-card.has-more');
            if (!card || !testimonialsSection.contains(card)) return;
            const tap = expandTap;
            clearExpandTap();
            if (!tap || tap.cancelled || tap.card !== card) return;
            event.preventDefault();
            toggleTestimonialMore(card);
        });
    }

    const occupationSelect = document.getElementById('occupationSelect');
    const occupationOtherWrap = document.getElementById('occupationOtherWrap');
    const occupationOther = document.getElementById('occupationOther');
    if (occupationSelect && occupationOtherWrap && occupationOther) {
        const syncOccupationOther = () => {
            const isOther = occupationSelect.value === 'Other';
            occupationOtherWrap.hidden = !isOther;
            occupationOther.required = isOther;
            if (!isOther) {
                occupationOther.value = '';
            }
        };
        occupationSelect.addEventListener('change', syncOccupationOther);
        syncOccupationOther();
    }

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

    const memberModal = document.getElementById('memberSuccessModal');
    const closeMemberModal = () => {
        if (!memberModal) return;
        memberModal.classList.remove('open');
        document.body.classList.remove('member-success-open');
        memberModal.remove();
        const url = new URL(window.location.href);
        url.searchParams.delete('sent');
        history.replaceState({}, '', url.pathname + url.search + url.hash);
    };
    if (memberModal) {
        document.body.classList.add('member-success-open');
        memberModal.querySelectorAll('[data-close-member-modal]').forEach((el) => {
            el.addEventListener('click', closeMemberModal);
        });
    }

    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape') {
            closeCareerModal();
            closeMemberModal();
        }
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
