@extends('layouts.app')

@section('title', 'Bibliothekskatalog')

@section('content')
<div class="page-heading">
    <div>
        <p class="eyebrow">Die gemeinsame Sammlung</p>
        <h1>Bibliothekskatalog</h1>
        <p class="subtitle">Bücher finden, entdecken und verwalten.</p>
    </div>
    <a class="btn btn-primary" href="{{ route('books.create') }}"><x-icon name="plus" /> Buch hinzufügen</a>
</div>
<x-saved-searches :saved-searches="$savedSearches" :catalog-view="$catalogView" :catalog-sort="$catalogSort" />
<section class="panel">
    <form method="GET" action="{{ route('books.index') }}">
        <input type="hidden" name="view" value="{{ $catalogView === 'covers' ? 'covers' : 'table' }}">
        <div class="filter-bar">
            <div class="field">
                <label for="q">Suche</label>
                <input class="input" id="q" name="q" value="{{ request('q') }}" placeholder="Titel, Autor, Verlag, ISBN, Medien-ID oder Schlagwort">
            </div>
            <div class="field">
                <label for="sort">Sortierung</label>
                <select id="sort" name="sort">
                    @foreach (['title' => 'Titel A–Z', 'author' => 'Autor A–Z', 'year' => 'Erscheinungsjahr (neueste)', 'newest' => 'Zuletzt erfasst'] as $value => $label)
                        <option value="{{ $value }}" @selected($catalogSort === $value)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <button type="submit" class="btn btn-primary"><x-icon name="search" /> Suchen</button>
        </div>
        <details class="catalog-filters" @if(request()->filled('reading') || request()->filled('availability') || request()->filled('issn') || request()->filled('doi') || request()->filled('media_type') || request()->filled('year_from') || request()->filled('year_to') || request()->filled('author') || request()->filled('publisher') || request()->filled('collection') || request()->filled('media_id') || request()->filled('owner') || request()->filled('location') || request()->filled('shelf') || request()->filled('classification') || request()->filled('keyword') || request()->filled('language')) open @endif>
        <summary>Weitere Filter</summary>
        <div class="filter-grid">
            <div class="field"><label for="reading">Mein Lesestatus</label><select id="reading" name="reading"><option value="">Alle</option>@foreach(['unread'=>'Ungelesen','reading'=>'Wird gelesen','finished'=>'Gelesen','abandoned'=>'Abgebrochen','wishlist'=>'Meine Leseliste'] as $value=>$label)<option value="{{ $value }}" @selected(request('reading')===$value)>{{ $label }}</option>@endforeach</select></div>
            <div class="field"><label for="availability">Verfügbarkeit</label><select id="availability" name="availability"><option value="">Alle</option>@foreach(['available'=>'Mindestens ein verfügbares Exemplar','loaned'=>'Mindestens ein ausgeliehenes Exemplar','no_copies'=>'Ohne physische Exemplare'] as $value=>$label)<option value="{{ $value }}" @selected(request('availability')===$value)>{{ $label }}</option>@endforeach</select></div>
            @foreach(['issn'=>'ISSN','doi'=>'DOI'] as $key=>$label)<div class="field"><label for="{{ $key }}">{{ $label }}</label><input id="{{ $key }}" name="{{ $key }}" class="input" value="{{ request($key) }}"></div>@endforeach
            <div class="field"><label for="media_type">Medientyp</label><select name="media_type" id="media_type"><option value="">Alle</option>@foreach(\App\Support\MediaTypes::LABELS as $type=>$label)<option value="{{ $type }}" @selected(request('media_type')===$type)>{{ $label }}</option>@endforeach</select></div>
            @foreach(['year_from'=>'Erscheinungsjahr von','year_to'=>'Erscheinungsjahr bis','author'=>'Autor','publisher'=>'Verlag'] as $key=>$label)<div class="field"><label for="{{ $key }}">{{ $label }}</label><input id="{{ $key }}" name="{{ $key }}" class="input" value="{{ request($key) }}" @if(str_starts_with($key,'year')) type="number" min="1450" max="2200" @endif></div>@endforeach
            <div class="field"><label for="collection">Reihe / Sammlung</label><select id="collection" name="collection"><option value="">Alle</option>@foreach($collections as $collection)<option value="{{ $collection->id }}" @selected(request('collection')==$collection->id)>{{ $collection->name }}</option>@endforeach</select></div>
            <div class="field"><label for="media_id">Medien-ID (mit Prüfzeichen)</label><input id="media_id" name="media_id" class="input" value="{{ request('media_id') }}" maxlength="7" autocapitalize="characters" spellcheck="false"></div>
            <div class="field">
                <label for="owner">Besitzer</label>
                <select id="owner" name="owner"><option value="">Alle Besitzer</option>
                    @foreach ($owners as $owner)<option value="{{ $owner->id }}" @selected(request('owner') == $owner->id)>{{ $owner->name }}</option>@endforeach
                </select>
            </div>
            <div class="field">
                <label for="location">Standort</label>
                <select id="location" name="location"><option value="">Alle Standorte</option>
                    @foreach ($locations as $location)<option value="{{ $location->id }}" @selected(request('location') == $location->id)>{{ $location->name }}</option>@endforeach
                </select>
            </div>
            <div class="field">
                <label for="shelf">Regal</label>
                <select id="shelf" name="shelf"><option value="">Alle Regale</option>
                    @foreach ($shelves as $shelf)<option value="{{ $shelf->id }}" @selected(request('shelf') == $shelf->id)>{{ $shelf->name }} ({{ $shelf->location->name ?? '' }})</option>@endforeach
                </select>
            </div>
            <div class="field">
                <label for="classification">Klassifikation</label>
                <select id="classification" name="classification" data-ddc><option value="">Alle Kategorien</option>
                    @foreach ($classifications as $classification)<option value="{{ $classification->id }}" data-parent="{{ $classification->parent_id }}" @selected(request('classification') == $classification->id)>{{ $classification->code }} · {{ $classification->name }}</option>@endforeach
                </select>
            </div>
            <div class="field">
                <label for="keyword">Schlagwort</label>
                <select id="keyword" name="keyword"><option value="">Alle Schlagwörter</option>
                    @foreach ($keywords as $keyword)<option value="{{ $keyword->id }}" @selected(request('keyword') == $keyword->id)>{{ $keyword->name }}</option>@endforeach
                </select>
            </div>
            <div class="field">
                <label for="language">Sprache</label>
                <input class="input" id="language" name="language" value="{{ request('language') }}" placeholder="z. B. de">
            </div>
            <div class="field" style="align-self:end">
                <a href="{{ route('books.index') }}" class="btn btn-outline">Filter zurücksetzen</a>
            </div>
        </div>
        <button type="submit" class="btn btn-primary filter-apply">Filter anwenden</button>
        </details>
    </form>
    <hr class="divider">
    <div class="button-row" style="justify-content:space-between;margin-bottom:16px">
        <p class="subtitle">{{ $books->total() }} Buchausgabe(n) gefunden</p>
        <div class="button-row">
            <a class="btn {{ $catalogView !== 'covers' ? 'btn-primary' : 'btn-outline' }} btn-sm" href="{{ route('books.index', array_merge(request()->except('page'), ['view'=>'table'])) }}"><x-icon name="list" /> Tabelle</a>
            <a class="btn {{ $catalogView === 'covers' ? 'btn-primary' : 'btn-outline' }} btn-sm" href="{{ route('books.index', array_merge(request()->except('page'), ['view'=>'covers'])) }}"><x-icon name="layout-grid" /> Coveransicht</a>
        </div>
    </div>
    @if ($catalogView === 'covers')
        <div class="cover-grid">
            @forelse ($books as $book)
                <a class="cover-card" href="{{ route('books.show', $book) }}">
                    @if ($book->cover_url)
                        <img class="cover-large" src="{{ $book->cover_url }}" alt="Cover von {{ $book->title }}" loading="lazy" referrerpolicy="no-referrer">
                    @else
                        <span class="cover-large cover-placeholder" aria-hidden="true">❦</span>
                    @endif
                    <span class="book-title">{{ $book->title }}</span>
                    <small>{{ $book->people->where('pivot.role','author')->pluck('name')->join(', ') }}</small>
                    <small>{{ $book->copies_count }} Exemplar(e)</small>
                </a>
            @empty
                <p class="muted">Keine Bücher gefunden.</p>
            @endforelse
        </div>
    @else
    <div class="table-scroll" role="region" aria-label="Buchliste" tabindex="0">
        <table class="book-table catalog-table">
            <thead><tr><th>Cover</th><th>Titel / Autor</th><th>Jahr</th><th>Klassifikation</th><th>Exemplare</th></tr></thead>
            <tbody>
            @forelse ($books as $book)
                <tr>
                    <td>
                        @if ($book->cover_url)
                            <img class="cover-thumb" src="{{ $book->cover_url }}" alt="Cover von {{ $book->title }}" loading="lazy" referrerpolicy="no-referrer">
                        @else
                            <span class="cover-thumb cover-placeholder" aria-hidden="true">❦</span>
                        @endif
                    </td>
                    <td><a class="book-title" href="{{ route('books.show', $book) }}">{{ $book->title }}</a>
                        @if ($book->subtitle)<div class="muted">{{ $book->subtitle }}</div>@endif
                        <div class="muted" style="font-size:.8rem">{{ $book->people->where('pivot.role','author')->pluck('name')->join(', ') ?: 'Ohne Autorenangabe' }}</div>
                    </td>
                    <td data-label="Jahr">{{ $book->publication_year ?: '–' }}</td>
                    <td data-label="Klassifikation"><small>{{ $book->classification?->code }} · {{ $book->classification?->name }}</small></td>
                    <td data-label="Exemplare">{{ $book->copies_count }}</td>
                </tr>
            @empty
                <tr class="empty-row"><td colspan="5"><div class="empty">Keine Bücher gefunden. <a href="{{ route('books.create') }}">Erstes Buch erfassen</a>.</div></td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    @endif
    @if ($books->hasPages())
        <nav class="pagination" aria-label="Seitennavigation">
            @if ($books->onFirstPage())<span class="muted">← Zurück</span>@else<a href="{{ $books->previousPageUrl() }}">← Zurück</a>@endif
            <span>Seite {{ $books->currentPage() }} von {{ $books->lastPage() }}</span>
            @if ($books->hasMorePages())<a href="{{ $books->nextPageUrl() }}">Weiter →</a>@else<span class="muted">Weiter →</span>@endif
        </nav>
    @endif
</section>
@endsection
