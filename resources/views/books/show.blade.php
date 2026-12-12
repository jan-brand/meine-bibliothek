@extends('layouts.app')

@section('title', $book->title)

@section('content')
<div class="page-heading">
    <div>
        <p class="eyebrow"><a href="{{ route('books.index') }}">← Zum Katalog</a> / Buchausgabe</p>
        <h1>{{ $book->title }}</h1>
        @if ($book->subtitle)<p class="subtitle">{{ $book->subtitle }}</p>@endif
    </div>
    <div class="button-row">
        <a class="btn btn-outline btn-sm" href="{{ route('citations.download',['bib',$book]) }}">BibTeX</a><a class="btn btn-outline btn-sm" href="{{ route('citations.download',['ris',$book]) }}">RIS</a>
        <a class="btn btn-outline" href="{{ route('books.edit', $book) }}"><x-icon name="edit" /> Metadaten bearbeiten</a>
        <form action="{{ route('books.destroy', $book) }}" method="POST" onsubmit="return confirm('Buch in den Papierkorb verschieben?')">
            @csrf @method('DELETE')
            <button type="submit" class="btn btn-danger"><x-icon name="trash" /> Buch entfernen</button>
        </form>
    </div>
</div>
<nav class="section-nav" aria-label="Abschnitte dieser Medienausgabe">
    <a href="#bibliographic">Metadaten</a><a href="#classification">Erschließung</a><a href="#physical-copies">Exemplare ({{ $book->copies->count() }})</a><a href="#digital-media">Dateien</a><a href="#reading">Lektüre</a><a href="#annotations">Anmerkungen</a>
</nav>
<div class="grid-two">
    <div class="stack">
        <section class="panel" id="bibliographic">
            <div class="book-hero">
                @if ($book->cover_url)
                    <img class="cover-large" src="{{ $book->cover_url }}" alt="Cover von {{ $book->title }}">
                @else
                    <span class="cover-large cover-placeholder" aria-hidden="true">❦</span>
                @endif
                <div class="book-hero__body">
                    <p class="eyebrow">Bibliografischer Datensatz</p>
                    <h2 style="margin-bottom:3px">{{ $book->title }}</h2>
                    <p class="subtitle" style="margin-bottom:16px">{{ $book->people->where('pivot.role', 'author')->pluck('name')->join(', ') ?: 'Ohne Autorenangabe' }}</p>
                    <dl class="detail-grid">
                        <dt>Medientyp</dt><dd>{{ \App\Support\MediaTypes::LABELS[$book->media_type] ?? 'Buch' }}</dd>
                        @foreach(\App\Support\MediaDetails::LABELS as $key=>$label)
                        @if($book->$key)<dt>{{ $label }}</dt><dd>{{ $book->$key }}</dd>@endif
                        @endforeach
                        <dt>ISBN</dt><dd>{{ $book->isbn13 ?: ($book->isbn10 ?: '–') }}</dd>
                        <dt>Verlag</dt><dd>{{ $book->publisher ?: '–' }}</dd>
                        <dt>Jahr</dt><dd>{{ $book->publication_year ?: '–' }}</dd>
                        <dt>Auflage</dt><dd>{{ $book->edition ?: '–' }}</dd>
                        <dt>Seiten</dt><dd>{{ $book->page_count ?: '–' }}</dd>
                        <dt>Sprache</dt><dd>{{ $book->language ?: '–' }}</dd>
                    </dl>
                </div>
            </div>
            @if ($book->description)
                <hr class="divider">
                <h3>Beschreibung</h3>
                <p style="white-space:pre-wrap">{{ $book->description }}</p>
            @endif
        </section>

        <section class="panel" id="classification">
            <h2>Inhaltliche Erschließung</h2>
            <p class="eyebrow">Klassifikation</p>
            <p>
                @if ($book->classification?->parent?->parent)
                    {{ $book->classification->parent->parent->code }} · {{ $book->classification->parent->parent->name }} /
                @endif
                @if ($book->classification?->parent)
                    {{ $book->classification->parent->code }} · {{ $book->classification->parent->name }} /
                @endif
                {{ $book->classification?->code }} · {{ $book->classification?->name }}
            </p>
            <p class="eyebrow" style="margin-top:22px">Schlagwörter</p>
            <div class="tags">
                @forelse ($book->keywords as $keyword)
                    <a class="tag" href="{{ route('books.index', ['keyword' => $keyword->id]) }}">{{ $keyword->name }}</a>
                @empty
                    <span class="muted">Noch keine Schlagwörter vergeben.</span>
                @endforelse
            </div>
        </section>

        <section class="panel" id="physical-copies">
            <h2>Physische Exemplare ({{ $book->copies->count() }})</h2>
            @if($book->copies->isNotEmpty())<a class="btn btn-outline btn-sm" href="{{ route('labels.index',['book'=>$book->id]) }}">Etiketten für alle Exemplare</a>@endif
            <div class="table-scroll">
                <table class="book-table copy-table">
                    <thead><tr><th>Besitzer</th><th>Standort</th><th>Regal</th><th>Aktionen</th></tr></thead>
                    <tbody>
                    @forelse ($book->copies as $copy)
                        <tr>
                            <td colspan="4">
                                <a class="btn btn-outline btn-sm" href="{{ route('loans.index',['media_id'=>$copy->media_id]) }}">Ausleihe</a> <a class="btn btn-outline btn-sm" href="{{ route('labels.index',['copy'=>$copy->id]) }}">Etikett drucken</a><p class="media-id-label">Medien-ID: <strong>{{ \App\Support\MediaId::format($copy->media_id) }}</strong> <button type="button" class="btn btn-outline btn-sm" data-copy-id="{{ \App\Support\MediaId::format($copy->media_id) }}" hidden>Kopieren</button><span class="help" role="status" data-copy-feedback></span></p>
                                <form action="{{ route('copies.update', $copy) }}" method="POST" class="inline-form">
                                    @csrf @method('PUT')
                                    <div class="field">
                                        <label for="copy-owner-{{ $copy->id }}">Besitzer</label>
                                        <select id="copy-owner-{{ $copy->id }}" name="owner_id" required>
                                            @foreach ($owners as $owner)<option value="{{ $owner->id }}" @selected($copy->owner_id === $owner->id)>{{ $owner->name }}</option>@endforeach
                                        </select>
                                    </div>
                                    <div class="field">
                                        <label for="copy-location-{{ $copy->id }}">Standort</label>
                                        <select id="copy-location-{{ $copy->id }}" name="location_id" data-location-select required>
                                            @foreach ($locations as $location)<option value="{{ $location->id }}" @selected($copy->location_id === $location->id)>{{ $location->name }}</option>@endforeach
                                        </select>
                                    </div>
                                    <div class="field">
                                        <label for="copy-shelf-{{ $copy->id }}">Regal</label>
                                        <select id="copy-shelf-{{ $copy->id }}" name="shelf_id" data-shelf-select>
                                            <option value="">Ohne Regal</option>
                                            @foreach ($shelves as $shelf)<option value="{{ $shelf->id }}" data-location-id="{{ $shelf->location_id }}" @selected($copy->shelf_id === $shelf->id)>{{ $shelf->name }}</option>@endforeach
                                        </select>
                                    </div>
                                    <div class="field"><label for="condition-{{ $copy->id }}">Zustand / Exemplarhinweis</label><input id="condition-{{ $copy->id }}" class="input" name="condition_note" maxlength="1000" value="{{ $copy->condition_note }}"></div>
                                    <button class="btn btn-outline btn-sm" type="submit">Speichern</button>
                                </form>
                                <form action="{{ route('copies.destroy', $copy) }}" method="POST" style="margin-top:7px" onsubmit="return confirm('Exemplar entfernen?')">
                                    @csrf @method('DELETE')
                                    <button class="btn btn-danger btn-sm" type="submit">Exemplar entfernen</button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="muted">Keine Exemplare vorhanden.</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
            <hr class="divider">
            <h3 id="add-copy">Weiteres Exemplar hinzufügen</h3>
            @if (request()->boolean('capture'))
                <p class="help">Diese Ausgabe ist bereits vorhanden. Bitte die Zuordnung des zusätzlichen Exemplars prüfen.</p>
            @endif
            <form action="{{ route('copies.store', $book) }}" method="POST" class="inline-form">
                @csrf
                <div class="field">
                    <label for="new-copy-owner">Besitzer *</label>
                    <select id="new-copy-owner" name="owner_id" required>
                        <option value="">Bitte wählen</option>
                        @foreach ($owners as $owner)<option value="{{ $owner->id }}" @selected(request()->boolean('capture') && session('catalog.capture_defaults.owner_id') == $owner->id)>{{ $owner->name }}</option>@endforeach
                    </select>
                </div>
                <div class="field">
                    <label for="new-copy-location">Standort *</label>
                    <select id="new-copy-location" name="location_id" data-location-select required>
                        <option value="">Bitte wählen</option>
                        @foreach ($locations as $location)<option value="{{ $location->id }}" @selected(request()->boolean('capture') && session('catalog.capture_defaults.location_id') == $location->id)>{{ $location->name }}</option>@endforeach
                    </select>
                </div>
                <div class="field">
                    <label for="new-copy-shelf">Regal</label>
                    <select id="new-copy-shelf" name="shelf_id" data-shelf-select>
                        <option value="">Ohne Regal</option>
                        @foreach ($shelves as $shelf)<option value="{{ $shelf->id }}" data-location-id="{{ $shelf->location_id }}" @selected(request()->boolean('capture') && session('catalog.capture_defaults.shelf_id') == $shelf->id)>{{ $shelf->name }}</option>@endforeach
                    </select>
                </div>
                <button class="btn btn-primary" type="submit"><x-icon name="plus" /> Exemplar hinzufügen</button>
                <button class="btn btn-outline" type="submit" name="continue_scanning" value="1">Exemplar speichern und weiter erfassen</button>
            </form>
        </section>
        <x-digital-media :book="$book" />
        <section class="panel">
            <details>
                <summary>Metadatenquellen</summary>
                @if ($book->ddc_notations)<p>Original-DDC: {{ $book->ddc_notations }}</p>@endif
                @if ($book->dnb_subject_groups)<p>DNB-Sachgruppen: {{ $book->dnb_subject_groups }}</p>@endif
                @foreach ($sources as $source)
                    <div class="reading-row">
                        <span>{{ $source->field_name }} · {{ ['dnb'=>'DNB','open_library'=>'Open Library','google_books'=>'Google Books'][$source->source] ?? $source->source }}<br><small>{{ $source->retrieved_value }}</small></span>
                        <small>{{ $source->confirmed_at ? 'Übereinstimmend' : 'Alternativ / geändert' }}</small>
                    </div>
                @endforeach
                @if ($sources->isEmpty())<p class="muted">Keine externen Quellen dokumentiert.</p>@endif
            </details>
        </section>
        <section class="panel">
            <details>
                <summary>Änderungsverlauf</summary>
                @php($actions = ['created' => 'Angelegt', 'updated' => 'Bearbeitet', 'deleted' => 'Entfernt', 'restored' => 'Wiederhergestellt'])
                @forelse ($history as $event)
                    <div class="reading-row">
                        <span>{{ $event->entity_type === 'books' ? 'Buchausgabe' : 'Exemplar #'.$event->entity_id }} · {{ $actions[$event->action] ?? $event->action }}<br><small>{{ $event->actor ?? 'System' }}</small></span>
                        <small>{{ \Illuminate\Support\Carbon::parse($event->created_at)->format('d.m.Y H:i') }}</small>
                    </div>
                @empty
                    <p class="muted">Noch kein Änderungsverlauf vorhanden.</p>
                @endforelse
            </details>
        </section>
    </div>

    <aside class="stack">
        <section class="panel" id="reading">
            <h2>Meine Lektüre</h2>
            <form action="{{ route('reading.status', $book) }}" method="POST" class="stack">
                @csrf @method('PUT')
                <div class="field">
                    <label for="status">Mein Lesestatus</label>
                    <select id="status" name="status">
                        @foreach (['unread' => 'Ungelesen', 'reading' => 'Wird gelesen', 'finished' => 'Gelesen', 'abandoned' => 'Abgebrochen'] as $value => $label)
                            <option value="{{ $value }}" @selected(($myStatus?->status ?: 'unread') === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <label style="display:flex;align-items:center;gap:8px;font-size:.86rem">
                    <input type="checkbox" name="on_wishlist" value="1" @checked($myStatus?->on_wishlist)> Auf meine Leseliste
                </label>
                <div class="field">
                    <label for="started_at">Beginn (optional)</label>
                    <input class="input" type="date" id="started_at" name="started_at" value="{{ $myStatus?->started_at?->format('Y-m-d') }}">
                </div>
                <div class="field">
                    <label for="finished_at">Abschluss (optional)</label>
                    <input class="input" type="date" id="finished_at" name="finished_at" value="{{ $myStatus?->finished_at?->format('Y-m-d') }}">
                </div>
                <button class="btn btn-primary" type="submit">Lesestatus speichern</button>
            </form>
            <hr class="divider">
            <h3>Lesestatus in der Bibliothek</h3>
            @php($labels = ['unread' => 'Ungelesen', 'reading' => 'Wird gelesen', 'finished' => 'Gelesen', 'abandoned' => 'Abgebrochen'])
            @forelse ($book->readingStatuses as $entry)
                <div class="reading-row"><span>{{ $entry->user?->name }}</span><strong>{{ $labels[$entry->status] ?? $entry->status }}</strong></div>
            @empty
                <p class="muted">Noch keine Leseinformationen erfasst.</p>
            @endforelse
        </section>

        <section class="panel" id="annotations">
            <h2>Anmerkungen</h2>
            @forelse ($book->annotations as $note)
                <div class="note">
                    <div class="note__meta"><span>{{ $note->user?->name }}</span><span>{{ $note->is_shared ? 'Geteilt' : 'Privat' }}</span></div>
                    <p>{{ $note->body }}</p>
                    @if ($note->user_id === auth()->id())
                        <details>
                            <summary>Anmerkung bearbeiten</summary>
                            <form action="{{ route('annotations.update', $note) }}" method="POST" class="stack">
                                @csrf @method('PUT')
                                <div class="field"><label for="note-{{ $note->id }}">Text</label><textarea id="note-{{ $note->id }}" name="body" required maxlength="10000">{{ $note->body }}</textarea></div>
                                <label><input type="checkbox" name="is_shared" value="1" @checked($note->is_shared)> Für beide sichtbar</label>
                                <button class="btn btn-primary btn-sm">Änderungen speichern</button>
                            </form>
                        </details>
                        <form action="{{ route('annotations.destroy', $note) }}" method="POST">
                            @csrf @method('DELETE')
                            <button type="submit" class="btn btn-danger btn-sm">Löschen</button>
                        </form>
                    @endif
                </div>
            @empty
                <p class="muted">Noch keine sichtbaren Anmerkungen.</p>
            @endforelse
            <hr class="divider">
            <h3>Neue Anmerkung</h3>
            <form action="{{ route('annotations.store', $book) }}" method="POST" class="stack">
                @csrf
                <div class="field"><label for="body">Text</label><textarea id="body" name="body" required maxlength="10000"></textarea></div>
                <label style="display:flex;align-items:center;gap:8px;font-size:.86rem">
                    <input type="checkbox" name="is_shared" value="1"> Für beide Benutzer sichtbar
                </label>
                <p class="help">Ohne Häkchen bleibt die Anmerkung privat.</p>
                <button type="submit" class="btn btn-primary">Anmerkung speichern</button>
            </form>
        </section>

        <section class="panel">
            <h2>Regal anlegen</h2>
            <form action="{{ route('shelves.store') }}" method="POST" class="stack">
                @csrf
                <div class="field">
                    <label for="shelf-location">Standort</label>
                    <select id="shelf-location" name="location_id" required>
                        <option value="">Bitte wählen</option>
                        @foreach ($locations as $location)<option value="{{ $location->id }}">{{ $location->name }}</option>@endforeach
                    </select>
                </div>
                <div class="field">
                    <label for="shelf-name">Regalbezeichnung</label>
                    <input id="shelf-name" name="name" class="input" required maxlength="100" placeholder="z. B. Regal A">
                </div>
                <button class="btn btn-outline" type="submit">Regal anlegen</button>
            </form>
        </section>
    </aside>
</div>

@endsection
