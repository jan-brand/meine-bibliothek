export function validIsbnBarcode(value) {
    if (!/^97[89]\d{10}$/.test(value)) return false;
    return [...value].reduce((sum, digit, index) => sum + Number(digit) * (index % 2 ? 3 : 1), 0) % 10 === 0;
}

globalThis.document?.querySelectorAll('[data-scanner]').forEach(panel => {
    const start = panel.querySelector('[data-scanner-start]');
    const stop = panel.querySelector('[data-scanner-stop]');
    const video = panel.querySelector('video');
    const feedback = panel.querySelector('[data-scanner-feedback]');
    const isbn = document.querySelector('#isbn');
    let generation = 0;
    let stream;
    let controls;

    const halt = () => {
        generation++;
        controls?.stop();
        controls = undefined;
        stream?.getTracks().forEach(track => track.stop());
        video.srcObject?.getTracks().forEach(track => track.stop());
        stream = undefined;
        video.srcObject = null;
        video.hidden = true;
        stop.hidden = true;
        start.disabled = false;
    };

    const accept = (value, token) => {
        if (token !== generation || !validIsbnBarcode(value)) return false;
        halt();
        isbn.value = value;
        feedback.textContent = 'ISBN erkannt: ' + value + '. Bitte Angaben prüfen.';
        isbn.focus();
        document.dispatchEvent(new Event('isbn:scanned'));
        return true;
    };

    const photo = panel.querySelector('[data-scanner-photo]');
    photo?.addEventListener('change', async () => {
        const file = photo.files?.[0];
        if (!file) return;
        halt();
        const token = generation;
        const url = URL.createObjectURL(file);
        feedback.textContent = 'Barcode im Foto wird gesucht …';
        try {
            const {BrowserMultiFormatReader} = await import('@zxing/browser');
            const {BarcodeFormat, DecodeHintType} = await import('@zxing/library');
            const reader = new BrowserMultiFormatReader(new Map([[DecodeHintType.POSSIBLE_FORMATS, [BarcodeFormat.EAN_13]]]));
            const result = await reader.decodeFromImageUrl(url);
            if (!accept(result.getText(), token) && token === generation) feedback.textContent = 'Keine gültige ISBN erkannt.';
        } catch (_) {
            if (token === generation) feedback.textContent = 'Kein Barcode erkannt. Bitte ein scharfes Foto des Barcodes aufnehmen.';
        } finally {
            URL.revokeObjectURL(url);
            photo.value = '';
        }
    });
    stop.addEventListener('click', halt);
    window.addEventListener('pagehide', halt);
    start.addEventListener('click', async () => {
        halt();
        const token = generation;
        if (!navigator.mediaDevices?.getUserMedia) {
            feedback.textContent = 'Kamera benötigt HTTPS und Browserfreigabe. Bitte Barcode fotografieren oder ISBN manuell eingeben.';
            return;
        }
        start.disabled = true;
        stop.hidden = false;
        feedback.textContent = 'Kamera wird geöffnet …';
        try {
            const formats = typeof globalThis.BarcodeDetector?.getSupportedFormats === 'function' ? await BarcodeDetector.getSupportedFormats().catch(() => []) : [];
            if (token !== generation) return;
            video.hidden = false;
            if (formats.includes('ean_13')) {
                const detector = new BarcodeDetector({formats: ['ean_13']});
                const opened = await navigator.mediaDevices.getUserMedia({video: {facingMode: {ideal: 'environment'}}, audio: false});
                if (token !== generation) { opened.getTracks().forEach(track => track.stop()); return; }
                stream = opened;
                video.srcObject = stream;
                await video.play();
                const tick = async () => {
                    if (token !== generation) return;
                    try {
                        const codes = await detector.detect(video);
                        if (codes.some(code => accept(code.rawValue, token))) return;
                    } catch (_) { /* retry next frame */ }
                    if (token === generation) requestAnimationFrame(tick);
                };
                requestAnimationFrame(tick);
            } else {
                const {BrowserMultiFormatReader} = await import('@zxing/browser');
                const {BarcodeFormat, DecodeHintType} = await import('@zxing/library');
                if (token !== generation) return;
                const reader = new BrowserMultiFormatReader(new Map([[DecodeHintType.POSSIBLE_FORMATS, [BarcodeFormat.EAN_13]]]));
                const opened = await reader.decodeFromConstraints({video: {facingMode: {ideal: 'environment'}}, audio: false}, video, (result, error, currentControls) => {
                    if (token !== generation) { currentControls.stop(); return; }
                    if (result && accept(result.getText(), token)) currentControls.stop();
                });
                if (token !== generation) { opened.stop(); return; }
                controls = opened;
            }
            if (token === generation) feedback.textContent = 'Barcode auf der Buchrückseite in die Kamera halten.';
        } catch (_) {
            if (token !== generation) return;
            halt();
            feedback.textContent = 'Kamerazugriff nicht möglich. Bitte ISBN manuell eingeben.';
        }
    });
});
