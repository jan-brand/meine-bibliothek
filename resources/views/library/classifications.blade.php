@extends('layouts.app')
@section('title','Klassifikationen')
@section('content')
<div class="page-heading"><div><p class="eyebrow">Verwaltung</p><h1>DDC-Klassifikationen</h1><p class="subtitle">Vorhandene Sachgruppen und eigene Klassen pflegen.</p></div><a class="btn btn-outline" href="{{ route('settings.catalog') }}">Verwaltung</a></div>
<section class="panel"><h2>DDC recherchieren</h2><p class="help">Offizielle Notationen in WebDewey Search nachschlagen. DNB-Sachgruppen sind keine vollständige DDC-Systematik.</p><a class="btn btn-outline" href="https://deweysearchde.pansoft.de/webdeweysearch/" target="_blank" rel="noopener noreferrer">WebDewey Search öffnen</a><p class="help">Lokaler Bestand: {{ $all->count() }} Klassifikationsdatensätze (einschließlich eigener und historischer Klassen).</p></section>
<section class="panel"><h2>Neue Klasse</h2><form class="inline-form" method="POST" action="{{ route('classifications.store') }}">@csrf
<div class="field"><label for="code">DDC-Code (drei Ziffern)</label><input id="code" name="code" class="input" inputmode="numeric" pattern="[0-9]{3}" maxlength="3" required value="{{ old('code') }}"></div>
<div class="field"><label for="name">Eigene Bezeichnung</label><input id="name" name="name" class="input" required maxlength="255" value="{{ old('name') }}"></div><button class="btn btn-primary">Anlegen</button></form>
<p class="help">Die übergeordnete Klasse wird aus der Nummer ermittelt. Eigene Bezeichnungen sind keine offiziellen DDC-Lizenzdaten.</p></section>
<section class="panel"><h2>Klassen durchsuchen</h2><form class="inline-form" method="GET"><div class="field"><label for="q">Code oder Bezeichnung</label><input id="q" name="q" class="input" value="{{ $q }}"></div><button class="btn btn-primary">Suchen</button><a class="btn btn-outline" href="{{ route('classifications.index') }}">Zurücksetzen</a></form>
@forelse($visible as $class)
<details class="note"><summary>{{ str_repeat('— ', max(0,$class->level-1)) }}{{ $class->code }} · {{ $class->name }} ({{ $counts[$class->id] ?? 0 }})</summary>
<p class="help">Ebene {{ $class->level }} · Direkt zugeordnete aktive Buchausgaben</p><a href="{{ route('books.index',['classification'=>$class->id]) }}">Bücher einschließlich Unterklassen anzeigen</a>
<form method="POST" action="{{ route('classifications.update',$class) }}" class="inline-form">@csrf @method('PUT')<div class="field"><label for="class-{{ $class->id }}">Bezeichnung</label><input class="input" id="class-{{ $class->id }}" name="name" required maxlength="255" value="{{ $class->name }}"></div><button class="btn btn-outline">Speichern</button></form>
@if($class->level>1)<form method="POST" action="{{ route('classifications.destroy',$class) }}" onsubmit="return confirm('Unbenutzte Klasse löschen?')">@csrf @method('DELETE')<button class="btn btn-danger btn-sm">Löschen (nur unbenutzt)</button></form>@endif
</details>
@empty<p>Keine Klassen gefunden.</p>@endforelse</section>
@endsection
