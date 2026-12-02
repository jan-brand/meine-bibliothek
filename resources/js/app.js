import './metadata.js';

// Progressive enhancement: every form also works without JavaScript.
document.querySelectorAll('[data-location-select]').forEach((location) => {
    const form = location.closest('form');
    const shelf = form?.querySelector('[data-shelf-select]');
    if (!shelf) return;

    const update = () => {
        for (const option of shelf.options) {
            if (!option.value) continue;
            const allowed = option.dataset.locationId === location.value;
            option.disabled = !allowed;
            option.hidden = !allowed;
        }
        if (shelf.selectedOptions[0]?.disabled) shelf.value = '';
    };

    location.addEventListener('change', update);
    update();
});

document.querySelectorAll('[data-keyword-picker]').forEach((picker) => {
    const existing = JSON.parse(picker.dataset.existing || '[]');
    const hidden = picker.querySelector('[data-keyword-value]');
    const input = picker.querySelector('[data-keyword-input]');
    const selectedArea = picker.querySelector('[data-keyword-selected]');
    const optionsArea = picker.querySelector('[data-keyword-options]');
    const selected = (hidden.value || '').split(',').map(s => s.trim()).filter(Boolean);
    const normalized = value => value.trim().replace(/\s+/g, ' ').toLocaleLowerCase('de');
    const unique = () => [...new Map(selected.map(s => [normalized(s), s])).values()];

    const draw = () => {
        selected.splice(0, selected.length, ...unique());
        hidden.value = selected.join(', ');
        selectedArea.replaceChildren();
        optionsArea.replaceChildren();

        for (const word of selected) {
            const button = document.createElement('button');
            button.type = 'button';
            button.className = 'keyword-chip';
            button.setAttribute('aria-label', word + ' entfernen');
            button.textContent = word + ' ×';
            button.addEventListener('click', () => {
                selected.splice(selected.findIndex(w => normalized(w) === normalized(word)), 1);
                draw();
            });
            selectedArea.append(button);
        }

        const q = normalized(input.value);
        existing.filter(word => normalized(word).includes(q) && !selected.some(s => normalized(s) === normalized(word)))
            .slice(0, 20).forEach(word => {
                const button = document.createElement('button');
                button.type = 'button';
                button.className = 'keyword-chip';
                button.textContent = '+ ' + word;
                button.addEventListener('click', () => add(word));
                optionsArea.append(button);
            });
    };

    const add = value => {
        const word = value.trim().replace(/\s+/g, ' ');
        if (!word) return;
        const canonical = existing.find(t => normalized(t) === normalized(word)) || word;
        if (!selected.some(s => normalized(s) === normalized(canonical))) selected.push(canonical);
        input.value = '';
        draw();
        input.focus();
    };

    picker.querySelector('[data-keyword-add]').addEventListener('click', () => add(input.value));
    input.addEventListener('input', draw);
    input.addEventListener('keydown', event => {
        if (event.key === 'Enter' || event.key === ',') {
            event.preventDefault();
            add(input.value);
        }
    });
    picker.addEventListener('keywords:import', event => {
        String(event.detail || '').split(',').map(s => s.trim()).filter(Boolean).forEach(s => {
            if (!selected.some(w => normalized(w) === normalized(s))) selected.push(s);
        });
        draw();
    });
    draw();
});

// Browser-native scanning avoids an external dependency, but needs HTTPS and
// a browser with BarcodeDetector support. Manual ISBN entry always remains available.
document.querySelectorAll('[data-scanner]').forEach((panel) => {
    const start = panel.querySelector('[data-scanner-start]');
    const stop = panel.querySelector('[data-scanner-stop]');
    const video = panel.querySelector('video');
    const feedback = panel.querySelector('[data-scanner-feedback]');
    const isbnInput = document.querySelector('#isbn');
    let stream = null;
    let active = false;

    const halt = () => {
        active = false;
        stream?.getTracks().forEach(track => track.stop());
        stream = null;
        video.srcObject = null;
        video.hidden = true;
        stop.hidden = true;
    };

    stop.addEventListener('click', halt);
    window.addEventListener('pagehide', halt);

    start.addEventListener('click', async () => {
        if (!('BarcodeDetector' in window) || !navigator.mediaDevices?.getUserMedia) {
            feedback.textContent = 'Kamerascan in diesem Browser nicht verfügbar. Bitte ISBN manuell eingeben.';
            return;
        }

        try {
            const detector = new BarcodeDetector({formats: ['ean_13']});
            stream = await navigator.mediaDevices.getUserMedia({video: {facingMode: 'environment'}, audio: false});
            video.srcObject = stream;
            video.hidden = false;
            stop.hidden = false;
            await video.play();
            active = true;
            feedback.textContent = 'Barcode auf der Buchrückseite in die Kamera halten.';

            const tick = async () => {
                if (!active) return;
                try {
                    const barcodes = await detector.detect(video);
                    const candidate = barcodes.map(b => b.rawValue).find(v => /^97[89]\d{10}$/.test(v));
                    if (candidate) {
                        isbnInput.value = candidate;
                        feedback.textContent = 'ISBN erkannt: ' + candidate + '. Bitte Angaben prüfen.';
                        halt();
                        isbnInput.focus();
                        document.dispatchEvent(new Event('isbn:scanned'));
                        return;
                    }
                } catch (_ignored) { /* transient camera frame */ }
                if (active) requestAnimationFrame(tick);
            };
            requestAnimationFrame(tick);
        } catch (_error) {
            halt();
            feedback.textContent = 'Kamerazugriff nicht möglich. Bitte ISBN manuell eingeben.';
        }
    });
});
