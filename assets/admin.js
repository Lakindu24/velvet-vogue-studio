'use strict';

document.addEventListener('DOMContentLoaded', () => {
    document.querySelectorAll('[data-filter-target]').forEach(input => {
        const target = document.querySelector(input.dataset.filterTarget);
        if (!target) return;
        const panel = input.closest('.panel');
        const chips = panel.querySelector('.chips');
        const empty = panel.querySelector('.empty-row');
        const rows = () => target.tagName === 'TABLE'
            ? Array.from(target.tBodies[0].rows)
            : Array.from(target.children);

        function apply() {
            const q = input.value.trim().toLowerCase();
            const active = chips ? chips.querySelector('.chip.is-active') : null;
            const status = active ? active.dataset.value : '';
            let visible = 0;
            rows().forEach(row => {
                const matchText = !q || row.textContent.toLowerCase().includes(q);
                const matchStatus = !status || row.dataset.status === status
                    || (status === 'Open' && !['Replied', 'Closed'].includes(row.dataset.status));
                const show = matchText && matchStatus;
                row.hidden = !show;
                if (show) visible++;
            });
            if (empty) empty.hidden = visible > 0;
        }

        input.addEventListener('input', apply);
        if (chips) {
            chips.addEventListener('click', event => {
                const chip = event.target.closest('.chip');
                if (!chip) return;
                chips.querySelectorAll('.chip').forEach(c => {
                    c.classList.toggle('is-active', c === chip);
                    c.setAttribute('aria-pressed', String(c === chip));
                });
                apply();
            });
        }
    });
});

/* Colour swatch -> automatic colour name */
(() => {
    const palette = {
        Black: '#111111', Charcoal: '#36454f', Grey: '#808080', Silver: '#c0c0c0', White: '#ffffff',
        Ivory: '#fffff0', Cream: '#f5ecd7', Beige: '#d9c3a0', Sand: '#c2b280', Tan: '#b58b5a',
        Camel: '#c19a6b', Brown: '#6b4423', Chocolate: '#3b2418', Khaki: '#a39b6d',
        Red: '#d32f2f', Burgundy: '#6d1a2b', Maroon: '#800000', Rust: '#b7410e', Orange: '#f57c00',
        Terracotta: '#c8663d', Coral: '#ff7f6e', Pink: '#f48fb1', 'Dusty Rose': '#d4a1a6', Blush: '#f3cfc6',
        Yellow: '#fbc02d', Mustard: '#d4a017', Gold: '#c9a227',
        Olive: '#6b7b3a', Green: '#388e3c', 'Forest Green': '#1f4d2b', Sage: '#9caf88', Mint: '#a8d5ba',
        Teal: '#00796b', Turquoise: '#26c6da', 'Sky Blue': '#87ceeb', Blue: '#1976d2', Navy: '#1b2a49',
        Denim: '#3f5f8a', Indigo: '#3f3d99', Purple: '#7b1fa2', Lilac: '#b39ddb', Mauve: '#a07fa3',
        Lavender: '#c9b6e4', Plum: '#6a2c5f'
    };
    const entries = Object.entries(palette).map(([name, hex]) => [name, parse(hex)]);

    function parse(hex) {
        const n = parseInt(hex.slice(1), 16);
        return [(n >> 16) & 255, (n >> 8) & 255, n & 255];
    }

    function nameFor(hex) {
        const [r, g, b] = parse(hex);
        let best = '';
        let bestDistance = Infinity;
        for (const [name, [pr, pg, pb]] of entries) {
            // Weighted RGB distance approximates perceived difference.
            const rm = (r + pr) / 2;
            const d = (2 + rm / 256) * (r - pr) ** 2 + 4 * (g - pg) ** 2 + (2 + (255 - rm) / 256) * (b - pb) ** 2;
            if (d < bestDistance) { bestDistance = d; best = name; }
        }
        return best;
    }

    document.addEventListener('DOMContentLoaded', () => {
        document.querySelectorAll('input[type="color"][name="hex"]').forEach(swatch => {
            const form = swatch.closest('form');
            const nameInput = form && form.querySelector('input[name="color_name"]');
            if (!nameInput) return;

            const hint = document.createElement('span');
            hint.className = 'swatch-hint';
            swatch.insertAdjacentElement('afterend', hint);

            let auto = nameInput.value.trim() === '';
            nameInput.addEventListener('input', () => { auto = nameInput.value.trim() === ''; });

            function sync() {
                const detected = nameFor(swatch.value);
                hint.textContent = swatch.value.toUpperCase() + ' · closest: ' + detected;
                if (auto) nameInput.value = detected;
            }

            swatch.addEventListener('input', sync);
            swatch.addEventListener('change', sync);
            sync();
        });
    });
})();

/* Generate a recoloured product photo from the swatch when none is uploaded */
(() => {
    function hexToRgb(hex) {
        const n = parseInt(hex.slice(1), 16);
        return [(n >> 16) & 255, (n >> 8) & 255, n & 255];
    }

    function recolour(image, hex, canvas, maxSize) {
        const scale = Math.min(1, maxSize / Math.max(image.naturalWidth, image.naturalHeight));
        const w = Math.max(1, Math.round(image.naturalWidth * scale));
        const h = Math.max(1, Math.round(image.naturalHeight * scale));
        canvas.width = w;
        canvas.height = h;
        const ctx = canvas.getContext('2d', { willReadFrequently: true });
        ctx.drawImage(image, 0, 0, w, h);
        const data = ctx.getImageData(0, 0, w, h);
        const px = data.data;
        const [tr, tg, tb] = hexToRgb(hex);
        const lum = (r, g, b) => 0.299 * r + 0.587 * g + 0.114 * b;
        const isBackground = (r, g, b, a) => a < 20 || (Math.min(r, g, b) > 228 && Math.max(r, g, b) - Math.min(r, g, b) < 18);

        let sum = 0;
        let count = 0;
        for (let i = 0; i < px.length; i += 4) {
            if (isBackground(px[i], px[i + 1], px[i + 2], px[i + 3])) continue;
            sum += lum(px[i], px[i + 1], px[i + 2]);
            count++;
        }
        const reference = count ? Math.max(20, sum / count) : 128;

        for (let i = 0; i < px.length; i += 4) {
            const r = px[i], g = px[i + 1], b = px[i + 2];
            if (isBackground(r, g, b, px[i + 3])) continue;
            const ratio = lum(r, g, b) / reference;
            if (ratio <= 1) {
                px[i] = tr * ratio;
                px[i + 1] = tg * ratio;
                px[i + 2] = tb * ratio;
            } else {
                const k = Math.min(1, (ratio - 1) * 0.6);
                px[i] = tr + (255 - tr) * k;
                px[i + 1] = tg + (255 - tg) * k;
                px[i + 2] = tb + (255 - tb) * k;
            }
        }
        ctx.putImageData(data, 0, 0);
    }

    document.addEventListener('DOMContentLoaded', () => {
        const form = document.querySelector('form.add-colour[data-base-image]');
        if (!form || !form.dataset.baseImage) return;
        const swatch = form.querySelector('input[name="hex"]');
        const file = form.querySelector('input[type="file"]');
        const box = form.querySelector('.colour-preview');
        const canvas = box.querySelector('canvas');
        const base = new Image();
        let ready = false;

        function render(maxSize) {
            if (ready) recolour(base, swatch.value, canvas, maxSize);
        }

        function refresh() {
            const generated = ready && file.files.length === 0;
            box.hidden = !generated;
            if (generated) render(180);
        }

        base.onload = () => { ready = true; refresh(); };
        base.src = form.dataset.baseImage;
        swatch.addEventListener('input', refresh);
        file.addEventListener('change', refresh);

        let submitting = false;
        form.addEventListener('submit', event => {
            if (submitting || !ready || file.files.length > 0) return;
            event.preventDefault();
            render(1000);
            canvas.toBlob(blob => {
                if (!blob) { submitting = true; form.submit(); return; }
                const transfer = new DataTransfer();
                transfer.items.add(new File([blob], 'generated-colour.webp', { type: blob.type }));
                file.files = transfer.files;
                submitting = true;
                form.submit();
            }, 'image/webp', 0.9);
        });
    });
})();
