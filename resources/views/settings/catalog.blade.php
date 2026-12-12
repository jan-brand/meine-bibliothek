@extends('layouts.app')
@section('title', 'Bibliotheksverwaltung')
@section('content')
<div class="page-heading"><div><p class="eyebrow">Verwaltung</p><h1>Bibliotheksverwaltung</h1><p class="subtitle">Besitzer, Standorte, Regale und Schlagwörter pflegen.</p></div></div>
<div class="stack">
<section class="panel"><h2>Systemdiagnose</h2><p class="help">Sicherheitsstatus, Speicher und Sicherungsintervalle prüfen.</p><a class="btn btn-outline" href="{{ route('system.health') }}">Systemstatus anzeigen</a></section>
<section class="panel"><h2>Aktivitätsprotokoll</h2><a class="btn btn-outline" href="{{ route('activity.index') }}">Bestandsänderungen anzeigen</a></section>
<section class="panel"><h2>Literaturdaten und Import</h2><div class="button-row"><a class="btn btn-outline" href="{{ route('imports.index') }}">CSV / ISBN importieren</a><a class="btn btn-outline" href="{{ route('citations.download','bib') }}">BibTeX exportieren</a><a class="btn btn-outline" href="{{ route('citations.download','ris') }}">RIS exportieren</a></div></section>
<section class="panel"><h2>DDC-Klassifikation</h2><p class="help">Klassifikationen durchsuchen und eigene Bezeichnungen pflegen.</p><a class="btn btn-outline" href="{{ route('classifications.index') }}">Klassifikationen verwalten</a></section>
<section class="panel"><h2>Datenexport</h2><p class="help">CSV mit aktiven Buchausgaben und Exemplaren. Persönliche Anmerkungen und Zugangsdaten sind nicht enthalten.</p><a class="btn btn-outline" href="{{ route('catalog.export') }}"><x-icon name="download" /> Katalog als CSV herunterladen</a></section>
@foreach (['owners' => ['Besitzer', $owners], 'locations' => ['Standorte', $locations], 'shelves' => ['Regale', $shelves]] as $type => [$label, $items])
<section class="panel">
<h2>{{ $label }}</h2>
@foreach ($items as $item)
<form class="inline-form" method="POST" action="{{ route('settings.update', [$type, $item->id]) }}" style="margin-bottom:12px">
@csrf @method('PUT')
<div class="field"><label for="{{ $type }}-{{ $item->id }}">Bezeichnung</label><input class="input" id="{{ $type }}-{{ $item->id }}" name="name" value="{{ $item->name }}" required maxlength="100"></div>
@if ($type === 'shelves')
<input type="hidden" name="location_id" value="{{ $item->location_id }}"><span>{{ $item->location->name }}</span>
@endif
<button class="btn btn-outline btn-sm">Speichern</button>
</form>
@endforeach
<hr class="divider">
<form class="inline-form" method="POST" action="{{ route('settings.store', $type) }}">
@csrf
<div class="field"><label for="new-{{ $type }}">Neue Bezeichnung</label><input class="input" id="new-{{ $type }}" name="name" required maxlength="100"></div>
@if ($type === 'shelves')
<div class="field"><label for="new-shelf-location">Standort</label><select id="new-shelf-location" name="location_id" required><option value="">Bitte wählen</option>@foreach ($locations as $location)<option value="{{ $location->id }}">{{ $location->name }}</option>@endforeach</select></div>
@endif
<button class="btn btn-primary">Hinzufügen</button>
</form>
</section>
@endforeach
<section class="panel">
<h2>Schlagwörter</h2>
<form class="inline-form" method="POST" action="{{ route('settings.store', 'keywords') }}">
@csrf
<div class="field"><label for="new-keyword">Neues Schlagwort</label><input class="input" id="new-keyword" name="name" required maxlength="100"></div>
<button class="btn btn-primary">Hinzufügen</button>
</form>
<hr class="divider">
@foreach ($keywords as $keyword)
<details class="note">
<summary>{{ $keyword->name }} · {{ $keyword->books_count }} aktive Buchausgabe(n)</summary>
<form method="POST" class="inline-form" action="{{ route('settings.update', ['keywords', $keyword->id]) }}">
@csrf @method('PUT')
<div class="field"><label for="keyword-{{ $keyword->id }}">Bezeichnung</label><input class="input" id="keyword-{{ $keyword->id }}" name="name" value="{{ $keyword->name }}" required maxlength="100"></div>
<button class="btn btn-outline btn-sm">Umbenennen</button>
</form>
@if ($allKeywords->count() > 1)
<form method="POST" class="inline-form" action="{{ route('settings.keywords.merge', $keyword) }}" onsubmit="return confirm('Schlagwort und alle Zuordnungen zusammenführen?')">
@csrf
<div class="field"><label for="target-{{ $keyword->id }}">Zusammenführen mit</label><select id="target-{{ $keyword->id }}" name="target_id" required><option value="">Bitte wählen</option>@foreach ($allKeywords as $target) @if ($target->id !== $keyword->id)<option value="{{ $target->id }}">{{ $target->name }}</option>@endif @endforeach</select></div>
<button class="btn btn-outline btn-sm">Zusammenführen</button>
</form>
@endif
<form method="POST" action="{{ route('settings.keywords.destroy', $keyword) }}" onsubmit="return confirm('Unbenutztes Schlagwort löschen?')">
@csrf @method('DELETE')
<button class="btn btn-danger btn-sm">Löschen (nur unbenutzt)</button>
</form>
</details>
@endforeach
{{ $keywords->links() }}
</section>
</div>
@endsection
