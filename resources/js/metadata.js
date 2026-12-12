const fieldNames = {
    title: 'Titel',
    subtitle: 'Untertitel',
    publisher: 'Verlag',
    publication_year: 'Erscheinungsjahr',
    edition: 'Auflage',
    page_count: 'Seitenzahl',
    language: 'Sprache',
    authors: 'Autoren',
    description: 'Beschreibung',
    cover_url: 'Cover',
    classification_id: 'Klassifikation',
    ddc_notations: 'DDC-Notationen',
    dnb_subject_groups: 'DNB-Sachgruppen',
    keywords_text: 'Schlagwörter',
};
const sourceNames = { dnb: 'DNB', open_library: 'Open Library', google_books: 'Google Books' };

document.querySelectorAll('[data-metadata-lookup]').forEach(button => {
    const panel = button.closest('[data-scanner]');
    const status = panel.querySelector('[data-metadata-feedback]');
    const alternatives = panel.querySelector('[data-metadata-alternatives]');
    const isbnInput = document.querySelector('#isbn');

    const applyValue = (field, value, overwrite = false) => {
        if (!Object.hasOwn(fieldNames, field)) return false;
        if (field === 'keywords_text') {
            document.querySelector('[data-keyword-picker]')?.dispatchEvent(
                new CustomEvent('keywords:import', {detail: String(value)})
            );
            return true;
        }

        const input = document.querySelector('[name="' + field + '"]');
        if (!input || (!overwrite && input.value.trim() !== '')) return false;
        input.value = String(value);
        input.dispatchEvent(new Event('change', {bubbles: true}));
        return true;
    };

    const show = text => { status.textContent = text; };

    let requestNumber=0;
    let controller;
    const lookup = async () => {
        const number=++requestNumber;
        controller?.abort();
        controller=new AbortController();
        const isbn = isbnInput?.value.trim();
        alternatives.replaceChildren();

        if (!isbn) {
            button.disabled=false;
            show('Bitte zuerst die ISBN scannen oder eingeben.');
            isbnInput?.focus();
            return;
        }

        button.disabled = true;
        show('Metadaten werden gesucht …');
        try {
            const response = await fetch(button.dataset.endpoint + '?isbn=' + encodeURIComponent(isbn), {
                headers: {Accept: 'application/json'},
                credentials: 'same-origin',
                signal: controller.signal, cache: 'no-store',
            });
            const result = await response.json();
            if(number!==requestNumber)return;
            if (isbnInput.value.trim() !== isbn) {
                show('ISBN geändert. Bitte Metadaten erneut abrufen.');
                return;
            }

            if (!response.ok) {
                show(result.message || 'Die Metadaten konnten nicht abgerufen werden.');
                return;
            }

            if (result.existing) {
                show('Diese Buchausgabe ist bereits im Katalog: ' + result.existing.title);
                if (result.existing.url) {
                    const link = document.createElement('a');
                    const target=new URL(result.existing.url,location.origin);
                    target.searchParams.set('capture','1');
                    target.hash='add-copy';
                    link.href=target.href;
                    link.className = 'btn btn-outline btn-sm';
                    link.textContent = 'Vorhandenes Buch öffnen und Exemplar hinzufügen';
                    alternatives.append(link);
                } else {
                    const note = document.createElement('p');
                    note.className = 'help';
                    note.textContent = 'Der Eintrag liegt im Papierkorb und muss zunächst wiederhergestellt werden.';
                    alternatives.append(note);
                }
                return;
            }

            const fields = result.fields || {};
            let count = 0;
            for (const [field, value] of Object.entries(fields)) {
                if (applyValue(field, value)) count += 1;
            }

            show(count
                ? count + ' Feld(er) ergänzt. Bitte alle Angaben überprüfen, bevor du speicherst.'
                : 'Keine zusätzlichen Daten gefunden oder die Felder sind bereits ausgefüllt.');

            for (const [field, options] of Object.entries(result.suggestions || {})) {
                if (!Object.hasOwn(fieldNames, field) || options.length < 2) continue;
                const distinct = [...new Map(options.map(x => [String(x.value), x])).values()];
                if (distinct.length < 2) continue;

                const row = document.createElement('div');
                row.className = 'metadata-conflict';
                const title = document.createElement('p');
                title.className = 'help';
                title.textContent = 'Abweichende Angaben – ' + fieldNames[field] + ':';
                row.append(title);

                for (const option of options) {
                    const alternative = document.createElement('button');
                    alternative.type = 'button';
                    alternative.className = 'btn btn-outline btn-sm';
                    alternative.style.margin = '0 6px 6px 0';
                    alternative.textContent = (sourceNames[option.source] || option.source) + ': ' + String(option.value).slice(0, 80);
                    alternative.title = 'Diesen Vorschlag für ' + fieldNames[field] + ' übernehmen';
                    alternative.addEventListener('click', () => applyValue(field, option.value, true));
                    row.append(alternative);
                }
                alternatives.append(row);
            }
        } catch (_error) {
            if(number!==requestNumber||_error.name==='AbortError')return;
            show('Metadatenanbieter derzeit nicht erreichbar. Eine manuelle Eingabe bleibt möglich.');
        } finally {
            if(number===requestNumber)button.disabled = false;
        }
    };

    button.addEventListener('click', lookup);
    document.addEventListener('isbn:scanned', lookup);
});
