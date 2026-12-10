@extends('layouts.app')

@section('title', $isEdit ? 'Buch bearbeiten' : 'Buch erfassen')

@section('content')
<div class="page-heading">
    <div>
        <p class="eyebrow">{{ $isEdit ? 'Bibliografische Daten' : 'Neue Buchausgabe' }}</p>
        <h1>{{ $isEdit ? 'Buch bearbeiten' : 'Buch erfassen' }}</h1>
        <p class="subtitle">Eine Buchausgabe wird einmal erfasst; zu ihr gehören beliebig viele Exemplare.</p>
    </div>
    <a href="{{ $isEdit ? route('books.show', $book) : route('books.index') }}" class="btn btn-outline">Zurück</a>
</div>
<form action="{{ $isEdit ? route('books.update', $book) : route('books.store') }}" method="POST" class="stack">
    @csrf
    @if ($isEdit) @method('PUT') @endif
    <section class="panel">
        <h2>Bibliografische Angaben</h2>
        @if (! $isEdit)
            <div class="scanner-panel" data-scanner>
                <div class="button-row">
                    <button class="btn btn-outline" type="button" data-scanner-start><x-icon name="barcode" /> ISBN mit Kamera scannen</button>
                    <button class="btn btn-primary" type="button" data-metadata-lookup data-endpoint="{{ route('books.metadata.lookup') }}">Metadaten abrufen</button>
                    <span class="help" role="status" data-scanner-feedback>Oder die ISBN direkt eingeben.</span>
                </div>
                <video hidden playsinline muted aria-label="Kameravorschau zur ISBN-Erkennung"></video>
                <div class="field"><label for="barcode-photo">Barcode fotografieren oder Bild auswählen</label><input id="barcode-photo" type="file" accept="image/*" capture="environment" data-scanner-photo><p class="help">Auch im lokalen HTTP-Netzwerk nutzbar, sofern der Browser die Fotoauswahl unterstützt.</p></div>
                <button hidden type="button" class="btn btn-outline btn-sm" data-scanner-stop>Scan beenden</button>
                <p class="help" role="status" data-metadata-feedback>Importvorschläge der DNB, Open Library und Google Books werden vor dem Speichern geprüft.</p>
                <div data-metadata-alternatives></div>
                <div class="stack" data-desktop-pair>
                    <div class="button-row"><button type="button" class="btn btn-outline" data-pair-start>Handy koppeln</button><a href="{{ route('scan.phone') }}" class="btn btn-outline">Dieses Handy als Scanner nutzen</a></div>
                    <p class="help" role="status" data-pair-status>Handy und PC müssen mit demselben Konto angemeldet sein.</p>
                    <div data-pair-details hidden>
                        <canvas aria-label="QR-Code zur Kopplung"></canvas><p class="help" data-pair-expiry></p>
                        <p>Auf dem Handy zuerst anmelden, dann QR-Code scannen oder Verbindungscode eingeben.</p>
                        <div class="field"><label for="desktop-pair-code">Verbindungscode (30 Minuten gültig)</label><input id="desktop-pair-code" class="input" readonly data-pair-code></div><button type="button" class="btn btn-outline" data-pair-copy>Verbindungscode kopieren</button>
                        <div class="button-row"><a href="{{ route('scan.phone') }}" data-pair-link target="_blank" rel="noopener noreferrer" class="btn btn-outline">Scanner-Link öffnen</a><button type="button" class="btn btn-outline" data-pair-stop>Verbindung trennen</button></div>
                    </div>
                    <button type="button" class="btn btn-primary" data-pair-apply hidden>Empfangene ISBN übernehmen</button>
                    <button type="button" class="btn btn-outline" data-pair-discard hidden>Empfangene ISBN verwerfen</button>
                </div>
            </div>
        @endif
        <div class="form-grid">
            <div class="field"><label for="media_type">Medientyp</label><select name="media_type" id="media_type">@foreach(\App\Support\MediaTypes::LABELS as $type=>$label)<option value="{{ $type }}" @selected(old('media_type', $book->media_type ?? 'book') === $type)>{{ $label }}</option>@endforeach</select></div>
            <div class="field">
                <label for="isbn">ISBN-10 oder ISBN-13</label>
                <input id="isbn" class="input" name="isbn" value="{{ old('isbn', $book->isbn13 ?: $book->isbn10) }}" placeholder="978…" inputmode="numeric">
            </div>
            <div class="field">
                <label for="language">Sprache</label>
                <input id="language" class="input" name="language" maxlength="10" value="{{ old('language', $book->language) }}" placeholder="de">
            </div>
            <div class="field full">
                <label for="title">Titel *</label>
                <input id="title" class="input" name="title" required maxlength="255" value="{{ old('title', $book->title) }}">
            </div>
            <div class="field full">
                <label for="subtitle">Untertitel</label>
                <input id="subtitle" class="input" name="subtitle" value="{{ old('subtitle', $book->subtitle) }}">
            </div>
            <div class="field full">
                <label for="authors">Autorinnen und Autoren</label>
                <input id="authors" class="input" name="authors" value="{{ old('authors', $isEdit ? $book->people->where('pivot.role','author')->pluck('name')->join(', ') : '') }}" placeholder="Namen mit Komma trennen">
            </div>
            <div class="field">
                <label for="publisher">Verlag</label>
                <input id="publisher" class="input" name="publisher" value="{{ old('publisher', $book->publisher) }}">
            </div>
            <div class="field">
                <label for="publication_year">Erscheinungsjahr</label>
                <input id="publication_year" class="input" type="number" min="1450" max="{{ now()->year + 2 }}" name="publication_year" value="{{ old('publication_year', $book->publication_year) }}">
            </div>
            <div class="field">
                <label for="edition">Auflage</label>
                <input id="edition" class="input" name="edition" value="{{ old('edition', $book->edition) }}">
            </div>
            <div class="field">
                <label for="page_count">Seitenzahl</label>
                <input id="page_count" class="input" type="number" min="1" name="page_count" value="{{ old('page_count', $book->page_count) }}">
            </div>
            <div class="field full">
                <label for="cover_url">Cover-URL (HTTPS)</label>
                <input id="cover_url" class="input" type="url" name="cover_url" value="{{ old('cover_url', $book->cover_url) }}">
            </div>
            <div class="field full">
                <label for="description">Beschreibung</label>
                <textarea id="description" name="description">{{ old('description', $book->description) }}</textarea>
            </div>
        </div>
    </section>
    <section class="panel"><h2>Erweiterte Mediendaten</h2><div class="form-grid">
    @foreach(\App\Support\MediaDetails::LABELS as $key=>$label)
    <div class="field"><label for="{{ $key }}">{{ $label }}</label><input id="{{ $key }}" name="{{ $key }}" class="input" value="{{ old($key,$book->$key) }}" @if($key==='duration_minutes') type="number" min="1" max="100000" @else maxlength="{{ $key==='doi'?300:($key==='issn'?20:80) }}" @endif></div>
    @endforeach</div><p class="help">Alle Angaben sind optional. ISSN wird mit Prüfziffer geprüft, DOI auf Format.</p></section>
    <section class="panel">
        <h2>Inhaltliche Erschließung</h2>
        <div class="field">
            <label for="classification_id">DDC / DNB-Sachgruppe *</label>
            <select id="classification_id" name="classification_id" data-ddc required>
                <option value="">Kategorie auswählen</option>
                @foreach ($classifications as $classification)
                    <option value="{{ $classification->id }}" data-parent="{{ $classification->parent_id }}" @selected(old('classification_id', $book->classification_id) == $classification->id)>{{ $classification->code }} · {{ $classification->name }}</option>
                @endforeach
            </select>
            <div class="help">Importierte Sachgruppen können vor dem Speichern korrigiert werden.</div>
        </div>
        <div class="form-grid">
            <div class="field"><label for="ddc_notations">Original-DDC-Notationen</label><input id="ddc_notations" name="ddc_notations" value="{{ old('ddc_notations', $book->ddc_notations) }}" class="input"></div>
            <div class="field"><label for="dnb_subject_groups">DNB-Sachgruppen (Original)</label><input id="dnb_subject_groups" name="dnb_subject_groups" value="{{ old('dnb_subject_groups', $book->dnb_subject_groups) }}" class="input"></div>
        </div>
        <div style="height:16px"></div>
        <div class="field">
            <label>Schlagwörter</label>
            @php($selectedKeywords = old('keywords_text', $isEdit ? $book->keywords->pluck('name')->join(', ') : ''))
            <div class="keyword-picker" data-keyword-picker data-existing="{{ json_encode($keywords->pluck('name')->all(), JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) }}">
                <input type="hidden" name="keywords_text" value="{{ $selectedKeywords }}" data-keyword-value>
                <div class="tags" data-keyword-selected></div>
                <div class="inline-form" style="margin-top:12px">
                    <div class="field">
                        <input class="input" aria-label="Schlagwort suchen oder neu anlegen" placeholder="Schlagwort suchen oder hinzufügen" data-keyword-input>
                    </div>
                    <button class="btn btn-outline" type="button" data-keyword-add>Hinzufügen</button>
                </div>
                <div class="keyword-options" data-keyword-options></div>
            </div>
            <div class="help">Vorhandene Begriffe auswählen, neue ergänzen. Gleich geschriebene Begriffe werden zusammengeführt.</div>
        </div>
    </section>
    @if (! $isEdit)
    <section class="panel">
        <h2>Erstes Exemplar</h2>
        <div class="form-grid">
            <div class="field">
                <label for="owner_id">Besitzer *</label>
                <select name="owner_id" id="owner_id" required>
                    <option value="">Bitte wählen</option>
                    @foreach ($owners as $owner)<option value="{{ $owner->id }}" @selected(old('owner_id', session('catalog.capture_defaults.owner_id')) == $owner->id)>{{ $owner->name }}</option>@endforeach
                </select>
            </div>
            <div class="field">
                <label for="location_id">Standort *</label>
                <select name="location_id" id="location_id" required data-location-select>
                    <option value="">Bitte wählen</option>
                    @foreach ($locations as $location)<option value="{{ $location->id }}" @selected(old('location_id', session('catalog.capture_defaults.location_id')) == $location->id)>{{ $location->name }}</option>@endforeach
                </select>
            </div>
            <div class="field">
                <label for="shelf_id">Regal (optional)</label>
                <select name="shelf_id" id="shelf_id" data-shelf-select>
                    <option value="">Ohne Regal</option>
                    @foreach ($shelves as $shelf)<option value="{{ $shelf->id }}" data-location-id="{{ $shelf->location_id }}" @selected(old('shelf_id', session('catalog.capture_defaults.shelf_id')) == $shelf->id)>{{ $shelf->name }}</option>@endforeach
                </select>
            </div>
        </div>
        <p class="help">Besitzer und Standort sind unabhängig voneinander.</p>
    </section>
    @endif
    <div class="button-row form-actions">
        <button class="btn btn-primary" type="submit"><x-icon name="device-floppy" /> {{ $isEdit ? 'Änderungen speichern' : 'Buch und Exemplar speichern' }}</button>
        @unless ($isEdit)
            <button class="btn btn-outline" type="submit" name="continue_scanning" value="1">Speichern und nächstes Buch erfassen</button>
        @endunless
        <a class="btn btn-outline" href="{{ $isEdit ? route('books.show', $book) : route('books.index') }}">Abbrechen</a>
    </div>
</form>
@endsection
