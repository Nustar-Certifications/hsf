(() => {
    'use strict';

    const cfg = window.HSF_RECEIPT;
    const form = document.getElementById('receipt-form');
    if (!cfg || !form) return;

    const canvas = document.getElementById('receipt-canvas');
    const message = document.getElementById('receipt-message');
    const buttons = [...document.querySelectorAll('[data-receipt-action]')];
    const sendForm = document.getElementById('receipt-send-form');
    const savedPanel = document.getElementById('receipt-saved');

    // All coordinates are PDF points measured from the top-left of the template.
    const PAGE_W = 595.5;
    const PAGE_H = 842.25;
    const INK = [0.102, 0.102, 0.102];
    const INK_CSS = 'rgb(26,26,26)';
    const ROW_EDGES = [309.8, 336.05, 362.2, 388.65, 414.8, 441.0, 467.4, 493.55, 519.75, 546.15, 572.35, 598.5];
    const ROWS = ['name', 'pan', 'gst', 'address', 'phone', 'email', 'amount', 'payment_mode', 'transaction_ref', 'donation_date', 'purpose'];
    const OPTIONAL = ['pan', 'gst', 'email', 'transaction_ref', 'purpose'];
    const CELL_X = 250;
    const CELL_W = 272;
    const CAP = 0.7;

    const FAMILY = { regular: '"HSFLora", "HSFRupee", Georgia, serif', bold: '"HSFLora", "HSFRupee", Georgia, serif' };
    const WEIGHT = { regular: 600, bold: 700 };

    const fontBytes = {};
    let background = null;
    let previewBg = null;
    let dirty = false;
    let busy = false;

    /* ---------- formatting ---------- */

    const clean = (v) => String(v || '').replace(/[\s\p{Z}\p{Cc}]+/gu, ' ').trim();

    const readForm = () => {
        const data = {};
        ['receipt_no', 'receipt_date', ...ROWS].forEach((k) => { data[k] = clean(form.elements[k].value); });
        ['receipt_no', 'pan', 'gst'].forEach((k) => { data[k] = data[k].toUpperCase(); });
        data.amount = data.amount.replace(/[,₹ ]/g, '');
        return data;
    };

    const formatDate = (v) => {
        const m = /^(\d{4})-(\d{2})-(\d{2})$/.exec(v || '');
        return m ? `${m[3]}/${m[2]}/${m[1]}` : '';
    };

    const groupIndian = (n) => {
        const s = String(n);
        if (s.length <= 3) return s;
        return s.slice(0, -3).replace(/\B(?=(\d{2})+(?!\d))/g, ',') + ',' + s.slice(-3);
    };

    const ONES = ['', 'One', 'Two', 'Three', 'Four', 'Five', 'Six', 'Seven', 'Eight', 'Nine', 'Ten', 'Eleven', 'Twelve', 'Thirteen', 'Fourteen', 'Fifteen', 'Sixteen', 'Seventeen', 'Eighteen', 'Nineteen'];
    const TENS = ['', '', 'Twenty', 'Thirty', 'Forty', 'Fifty', 'Sixty', 'Seventy', 'Eighty', 'Ninety'];
    const below100 = (n) => (n < 20 ? ONES[n] : TENS[Math.floor(n / 10)] + (n % 10 ? ' ' + ONES[n % 10] : ''));
    const words = (n) => {
        const out = [];
        [[10000000, 'Crore'], [100000, 'Lakh'], [1000, 'Thousand'], [100, 'Hundred']].forEach(([unit, label]) => {
            const q = Math.floor(n / unit);
            if (q) out.push(below100(q) + ' ' + label);
            n %= unit;
        });
        if (n) out.push(below100(n));
        return out.join(' ');
    };

    const formatAmount = (v) => {
        if (!/^\d{1,9}(\.\d{0,2})?$/.test(v || '')) return '';
        const total = Math.round(parseFloat(v) * 100);
        if (total <= 0) return '';
        const rupees = Math.floor(total / 100);
        const paise = total % 100;
        const figure = '₹ ' + groupIndian(rupees) + (paise ? '.' + String(paise).padStart(2, '0') : '/-');
        const parts = [];
        if (rupees) parts.push('Rupees ' + words(rupees));
        if (paise) parts.push(words(paise) + ' Paise');
        return figure + ' (' + parts.join(' and ') + ' Only)';
    };

    /* ---------- layout ---------- */

    const measureCtx = document.createElement('canvas').getContext('2d');
    const fontCss = (weight, px) => `${WEIGHT[weight]} ${px}px ${FAMILY[weight]}`;
    const width = (text, weight, size) => {
        measureCtx.font = fontCss(weight, 100);
        return (measureCtx.measureText(text).width / 100) * size;
    };

    const wrap = (text, weight, size, maxW) => {
        const lines = [];
        let line = '';
        const fits = (t) => width(t, weight, size) <= maxW;
        text.split(' ').forEach((word) => {
            const next = line ? line + ' ' + word : word;
            if (fits(next)) { line = next; return; }
            if (line) { lines.push(line); line = ''; }
            if (fits(word)) { line = word; return; }
            const at = word.indexOf('@');
            if (at > 0 && fits(word.slice(0, at + 1)) && fits(word.slice(at + 1))) {
                lines.push(word.slice(0, at + 1));
                line = word.slice(at + 1);
                return;
            }
            // Break a single overlong token (long email or reference).
            for (const ch of word) {
                if (line && !fits(line + ch)) { lines.push(line); line = ''; }
                line += ch;
            }
        });
        if (line) lines.push(line);
        return lines;
    };

    const fitCell = (text, weight, maxW) => {
        for (let size = 12.5; size >= 10.5; size -= 0.25) {
            if (width(text, weight, size) <= maxW) return { size, lines: [text] };
        }
        for (let size = 9.75; size >= 7.5; size -= 0.25) {
            const lines = wrap(text, weight, size, maxW);
            if (lines.length <= 2) return { size, lines };
        }
        for (let size = 7.25; size >= 5; size -= 0.25) {
            const lines = wrap(text, weight, size, maxW);
            if (lines.length <= 3) return { size, lines };
        }
        // Very long text: use as many smaller lines as the cell height allows.
        for (let size = 5.5; size >= 2.5; size -= 0.25) {
            const lines = wrap(text, weight, size, maxW);
            if (lines.length * size * 1.12 <= 23) return { size, lines };
        }
        const size = 2.5;
        const lines = wrap(text, weight, size, maxW).slice(0, 8);
        lines[7] = lines[7].slice(0, -1) + '…';
        return { size, lines, overflow: true };
    };

    const layout = (data) => {
        const runs = [];
        let overflow = false;
        const header = (text, x, y, size, maxW) => {
            if (!text) return;
            const w = width(text, 'bold', size);
            runs.push({ text, x, y, size: w > maxW ? size * (maxW / w) : size, weight: 'bold' });
        };
        header(data.receipt_no, 108.74, 169.76, 10.8, 160);
        header(formatDate(data.receipt_date), 479.11, 168.07, 11.5, 82);

        ROWS.forEach((key, i) => {
            let text = data[key] || '';
            if (key === 'amount') text = formatAmount(text);
            else if (key === 'donation_date') text = formatDate(text);
            else if (key === 'payment_mode') text = cfg.modes[text] || text;
            else if (!text && OPTIONAL.includes(key)) text = 'N/A';
            if (!text) return;

            const weight = key === 'amount' ? 'bold' : 'regular';
            // Small safety margin covers minor metric differences between canvas and PDF.
            const fit = fitCell(text, weight, CELL_W - 4);
            if (fit.overflow) overflow = true;
            const leading = fit.size * 1.12;
            const mid = (ROW_EDGES[i] + ROW_EDGES[i + 1]) / 2;
            const block = fit.size * CAP + leading * (fit.lines.length - 1);
            const first = mid - block / 2 + fit.size * CAP;
            fit.lines.forEach((line, n) => {
                runs.push({ text: line, x: CELL_X, y: first + n * leading, size: fit.size, weight });
            });
        });
        return { runs, overflow };
    };

    /* ---------- rendering ---------- */

    const drawCanvas = (target, runs, bg = background) => {
        const c = target.getContext('2d');
        const sx = target.width / PAGE_W;
        const sy = target.height / PAGE_H;
        c.drawImage(bg, 0, 0, target.width, target.height);
        c.fillStyle = INK_CSS;
        c.textBaseline = 'alphabetic';
        runs.forEach((r) => {
            c.font = fontCss(r.weight, r.size * sx);
            c.fillText(r.text, r.x * sx, r.y * sy);
        });
    };

    const makeCanvas = (w, h) => {
        const c = document.createElement('canvas');
        c.width = w;
        c.height = h;
        return c;
    };

    // Step down gradually so thin table lines stay smooth in the smaller preview.
    const setupPreview = () => {
        const targetW = 1240;
        let src = background;
        let w = src.naturalWidth;
        let h = src.naturalHeight;
        while (w > targetW) {
            w = Math.max(targetW, Math.round(w / 2));
            h = Math.round((w * background.naturalHeight) / background.naturalWidth);
            const next = makeCanvas(w, h);
            const c = next.getContext('2d');
            c.imageSmoothingQuality = 'high';
            c.drawImage(src, 0, 0, w, h);
            src = next;
        }
        previewBg = src;
        canvas.width = w;
        canvas.height = h;
    };
    const drawPreview = (runs) => drawCanvas(canvas, runs, previewBg);

    const toBlob = (target) => new Promise((resolve, reject) => {
        target.toBlob((b) => (b ? resolve(b) : reject(new Error('Could not create the image.'))), 'image/png');
    });

    const fetchBytes = async (url) => {
        const res = await fetch(url, { credentials: 'same-origin' });
        if (!res.ok || (res.headers.get('content-type') || '').includes('text/html')) {
            throw new Error('Could not load the receipt template. Reload the page or log in again.');
        }
        return res.arrayBuffer();
    };

    const loadScript = (src) => new Promise((resolve, reject) => {
        const s = document.createElement('script');
        s.src = src;
        s.onload = resolve;
        s.onerror = () => { s.remove(); reject(new Error('Could not load the PDF generator. Check your connection and try again.')); };
        document.head.appendChild(s);
    });

    let pdfAssets = null;
    const loadPdfAssets = () => {
        if (!pdfAssets) {
            pdfAssets = Promise.all([fetchBytes(cfg.templatePdf), ...cfg.libs.map(loadScript)])
                .then(([template]) => template)
                .catch((err) => { pdfAssets = null; throw err; });
        }
        return pdfAssets;
    };

    // Scripts the embedded font cannot shape (e.g. Devanagari) are placed as a 600 DPI transparent image.
    const rasterRun = async (r) => {
        const k = 600 / 72;
        const pad = 2;
        const w = width(r.text, r.weight, r.size) + pad * 2;
        const ascent = r.size * 1.3;
        const h = ascent + r.size * 0.6;
        const c = document.createElement('canvas');
        c.width = Math.ceil(w * k);
        c.height = Math.ceil(h * k);
        const g = c.getContext('2d');
        g.font = fontCss(r.weight, r.size * k);
        g.fillStyle = INK_CSS;
        g.fillText(r.text, pad * k, ascent * k);
        const bytes = await (await toBlob(c)).arrayBuffer();
        return { bytes, x: r.x - pad, top: r.y - ascent, w: c.width / k, h: c.height / k };
    };

    const buildPdf = async (data, runs) => {
        const template = await loadPdfAssets();
        const { PDFDocument, rgb } = window.PDFLib;
        const doc = await PDFDocument.load(template.slice(0));
        doc.registerFontkit(window.fontkit);
        const fonts = {
            regular: await doc.embedFont(fontBytes.regular, { subset: true }),
            bold: await doc.embedFont(fontBytes.bold, { subset: true }),
            rupee: await doc.embedFont(fontBytes.rupee, { subset: false }),
        };
        const charsets = { regular: new Set(fonts.regular.getCharacterSet()), bold: new Set(fonts.bold.getCharacterSet()) };
        const page = doc.getPage(0);
        const box = page.getMediaBox();
        const top = box.y + box.height;
        const color = rgb(...INK);

        for (const r of runs) {
            const supported = [...r.text].every((ch) => ch === '₹' || charsets[r.weight].has(ch.codePointAt(0)));
            if (!supported) {
                const img = await rasterRun(r);
                const embedded = await doc.embedPng(img.bytes);
                page.drawImage(embedded, { x: box.x + img.x, y: top - img.top - img.h, width: img.w, height: img.h });
                continue;
            }
            let x = box.x + r.x;
            r.text.split(/(₹)/).filter(Boolean).forEach((part) => {
                const font = part === '₹' ? fonts.rupee : fonts[r.weight];
                page.drawText(part, { x, y: top - r.y, size: r.size, font, color });
                x += font.widthOfTextAtSize(part, r.size);
            });
        }

        doc.setTitle(`Donation Receipt ${data.receipt_no} - ${data.name}`);
        doc.setAuthor('Humara Shikshalya Foundation');
        doc.setSubject('Donation Receipt');
        doc.setCreator('Humara Shikshalya Foundation');
        doc.setProducer('Humara Shikshalya Foundation');
        doc.setCreationDate(new Date());
        doc.setModificationDate(new Date());
        return new Blob([await doc.save()], { type: 'application/pdf' });
    };

    /* ---------- UI ---------- */

    const show = (text, type) => {
        message.hidden = !text;
        message.className = 'flash ' + (type || '');
        message.textContent = text || '';
    };

    const setBusy = (state) => {
        busy = state;
        buttons.forEach((b) => { b.disabled = state; });
        form.classList.toggle('is-busy', state);
        form.inert = state;
    };

    const dateInput = form.elements.receipt_date;
    const dateText = document.getElementById('receipt-date-text');
    const syncDate = () => { dateText.textContent = formatDate(dateInput.value) || 'Select date'; };
    (() => {
        const wrapEl = dateInput.parentElement;
        const btn = document.getElementById('receipt-date-btn');
        const cal = document.getElementById('receipt-cal');
        const today = dateInput.dataset.today;
        const MONTHS = ['January', 'February', 'March', 'April', 'May', 'June', 'July', 'August', 'September', 'October', 'November', 'December'];
        const pad = (n) => String(n).padStart(2, '0');
        let year = 0;
        let month = 0;

        wrapEl.classList.add('is-custom');
        dateInput.tabIndex = -1;
        dateInput.setAttribute('aria-hidden', 'true');
        document.getElementById('receipt-date-label').htmlFor = 'receipt-date-btn';
        btn.setAttribute('aria-expanded', 'false');

        const draw = () => {
            const offset = new Date(year, month, 1).getDay();
            const days = new Date(year, month + 1, 0).getDate();
            let cells = '<span></span>'.repeat(offset);
            for (let d = 1; d <= days; d++) {
                const iso = `${year}-${pad(month + 1)}-${pad(d)}`;
                const cls = (iso === dateInput.value ? ' is-selected' : '') + (iso === today ? ' is-today' : '');
                cells += `<button type="button" class="receipt-cal-day${cls}" data-day="${iso}" aria-label="${d} ${MONTHS[month]} ${year}" aria-pressed="${iso === dateInput.value}">${d}</button>`;
            }
            cal.innerHTML = `<div class="receipt-cal-head">
                <button type="button" data-move="-1" aria-label="Previous month">&#8249;</button>
                <strong aria-live="polite">${MONTHS[month]} ${year}</strong>
                <button type="button" data-move="1" aria-label="Next month">&#8250;</button>
            </div>
            <div class="receipt-cal-grid">${['Su', 'Mo', 'Tu', 'We', 'Th', 'Fr', 'Sa'].map((d) => `<span>${d}</span>`).join('')}${cells}</div>
            <button type="button" class="receipt-cal-today" data-day="${today}">Today</button>`;
        };
        const close = (refocus) => {
            cal.hidden = true;
            btn.setAttribute('aria-expanded', 'false');
            if (refocus) btn.focus();
        };
        btn.addEventListener('click', () => {
            if (!cal.hidden) { close(false); return; }
            const [y, m] = (dateInput.value || today).split('-').map(Number);
            year = y;
            month = m - 1;
            draw();
            cal.hidden = false;
            btn.setAttribute('aria-expanded', 'true');
            (cal.querySelector('.is-selected') || cal.querySelector('.receipt-cal-day')).focus();
        });
        cal.addEventListener('click', (e) => {
            const target = e.target.closest('button');
            if (!target) return;
            if (target.dataset.move) {
                const next = new Date(year, month + Number(target.dataset.move), 1);
                if (next.getFullYear() < 2000 || next.getFullYear() > 2099) return;
                year = next.getFullYear();
                month = next.getMonth();
                draw();
                cal.querySelector(`[data-move="${target.dataset.move}"]`).focus();
                return;
            }
            dateInput.value = target.dataset.day;
            dateInput.dispatchEvent(new Event('input', { bubbles: true }));
            close(true);
        });
        document.addEventListener('click', (e) => {
            if (!cal.hidden && !e.composedPath().includes(wrapEl) && e.target.id !== 'receipt-date-label') close(false);
        });
        wrapEl.addEventListener('keydown', (e) => {
            if (e.key === 'Escape' && !cal.hidden) close(true);
        });
    })();
    form.elements.donation_date.addEventListener('click', (e) => {
        try { e.target.showPicker(); } catch (err) { /* native picker still works */ }
    });

    let frame = 0;
    const render = () => {
        if (!background || frame) return;
        frame = requestAnimationFrame(() => {
            frame = 0;
            drawPreview(layout(readForm()).runs);
        });
    };

    const post = async (body) => {
        const res = await fetch(cfg.saveUrl, { method: 'POST', body, credentials: 'same-origin' });
        let json;
        try { json = await res.json(); } catch (e) {
            throw new Error('The server did not respond as expected. Your session may have expired; log in again in another tab and retry.');
        }
        if (!json.ok) {
            const err = new Error((json.errors || ['Could not save the receipt.']).join(' '));
            err.retry = !!json.retry;
            throw err;
        }
        return json;
    };

    const payload = (step, data) => {
        const body = new FormData();
        body.append('token', form.elements.token.value);
        body.append('id', cfg.id);
        body.append('step', step);
        Object.entries(data).forEach(([k, v]) => body.append(k, v));
        return body;
    };

    const download = (blob, name) => {
        const url = URL.createObjectURL(blob);
        const a = document.createElement('a');
        a.href = url;
        a.download = name;
        document.body.appendChild(a);
        a.click();
        a.remove();
        setTimeout(() => URL.revokeObjectURL(url), 60000);
    };

    const applySaved = (res) => {
        cfg.id = res.id;
        cfg.hasPdf = true;
        dirty = false;
        Object.entries(res.data).forEach(([k, v]) => {
            form.elements[k].value = k === 'amount' ? v.replace(/\.00$/, '') : v;
        });
        history.replaceState(null, '', res.viewUrl);
        document.getElementById('receipt-title').textContent = res.data.name;
        document.getElementById('receipt-state').textContent = res.status === 'sent' ? 'Emailed to donor' : 'Receipt ready';
        if (res.status !== 'sent') document.getElementById('receipt-sent-at').textContent = '';
        savedPanel.hidden = false;
        savedPanel.querySelectorAll('form').forEach((f) => f.setAttribute('action', res.viewUrl));
        document.getElementById('receipt-saved-empty').hidden = true;
        const link = document.getElementById('receipt-saved-link');
        link.hidden = false;
        link.querySelector('a').href = res.pdfUrl;
        const hasEmail = res.data.email !== '';
        document.getElementById('receipt-send-email').textContent = res.data.email;
        document.getElementById('receipt-send-note').hidden = !hasEmail;
        document.getElementById('receipt-send-missing').hidden = hasEmail;
        sendForm.querySelector('button').disabled = !hasEmail;
        document.getElementById('receipt-delete').href = res.deleteUrl;
    };

    const generate = async (action) => {
        const { data } = await post(payload('check', readForm()));
        const { runs, overflow } = layout(data);
        if (overflow) throw new Error('Some text is too long to fit on the receipt. Please shorten it.');
        const pdf = await buildPdf(data, runs);
        drawPreview(runs);
        let file = pdf;
        if (action === 'png') {
            const full = makeCanvas(background.naturalWidth, background.naturalHeight);
            drawCanvas(full, runs);
            file = await toBlob(full);
        }

        const body = payload('save', data);
        body.append('receipt_pdf', pdf, 'receipt.pdf');
        return { res: await post(body), file };
    };

    const run = async (action) => {
        if (busy || !form.reportValidity()) return;
        setBusy(true);
        show('Generating receipt…', 'info');
        try {
            loadPdfAssets().catch(() => {});
            let result;
            // Regenerate if another receipt took this number in the meantime.
            for (let attempt = 1; !result; attempt++) {
                try {
                    result = await generate(action);
                } catch (err) {
                    if (!err.retry || attempt >= 3) throw err;
                }
            }
            const { res, file } = result;
            applySaved(res);
            syncDate();

            const no = res.data.receipt_no;
            if (action === 'save') {
                show(`Receipt ${no} saved.`, 'success');
            } else {
                download(file, `${res.filename}.${action}`);
                show(`Receipt ${no} saved and downloaded.`, 'success');
            }
        } catch (err) {
            console.error(err);
            show(err.message || 'Something went wrong. Please try again.', 'error');
            message.scrollIntoView({ block: 'nearest', behavior: 'smooth' });
        } finally {
            setBusy(false);
        }
    };

    form.addEventListener('input', (e) => {
        const el = e.target;
        if (el.hasAttribute('data-uppercase')) {
            const { selectionStart: s, selectionEnd: end } = el;
            el.value = el.value.toUpperCase();
            el.setSelectionRange(s, end);
        }
        dirty = true;
        syncDate();
        render();
    });
    form.addEventListener('change', () => { syncDate(); render(); });
    form.addEventListener('submit', (e) => e.preventDefault());
    buttons.forEach((b) => b.addEventListener('click', () => run(b.dataset.receiptAction)));
    sendForm.addEventListener('submit', (e) => {
        if (dirty) {
            e.preventDefault();
            show('You have unsaved changes. Save the receipt before emailing it.', 'error');
            message.scrollIntoView({ block: 'center', behavior: 'smooth' });
        }
    });
    window.addEventListener('beforeunload', (e) => {
        if (dirty) { e.preventDefault(); e.returnValue = ''; }
    });
    savedPanel.querySelector('.receipt-manual form').addEventListener('submit', () => { dirty = false; });
    syncDate();

    const loadFont = async (key, family, descriptors) => {
        fontBytes[key] = await fetchBytes(cfg.fonts[key]);
        const face = new FontFace(family, fontBytes[key].slice(0), descriptors);
        document.fonts.add(await face.load());
    };

    (async () => {
        const loading = document.getElementById('receipt-loading');
        try {
            const [png] = await Promise.all([
                fetchBytes(cfg.templatePng),
                loadFont('regular', 'HSFLora', { weight: '600' }),
                loadFont('bold', 'HSFLora', { weight: '700' }),
                loadFont('rupee', 'HSFRupee', { weight: '100 900', unicodeRange: 'U+20B9' }),
            ]);
            const img = new Image();
            img.src = URL.createObjectURL(new Blob([png], { type: 'image/png' }));
            await img.decode();
            background = img;
            setupPreview();
            drawPreview(layout(readForm()).runs);
            loading.hidden = true;
            setBusy(false);
            loadPdfAssets().catch(() => {});
        } catch (err) {
            console.error(err);
            loading.textContent = 'Preview unavailable.';
            show(err.message || 'Could not load the receipt template.', 'error');
        }
    })();
})();
