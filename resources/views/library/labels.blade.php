@extends('layouts.app')
@section('title','Medien-ID-Etiketten')
@section('content')
<div class="label-controls">
    <div class="page-heading"><div><p class="eyebrow">Bestandsverwaltung</p><h1>Medien-ID-Etiketten</h1></div><button type="button" class="btn btn-primary" data-print-labels>Drucken</button></div>
    <p>Nur aktive Exemplare. QR-Codes enthalten ausschließlich die Medien-ID, keine Internetadresse oder personenbezogenen Angaben.</p>
    <form method="GET" class="panel inline-form">
        @foreach(['copy','book'] as $key)@if(request()->filled($key))<input type="hidden" name="{{ $key }}" value="{{ request($key) }}">@endif @endforeach
        <div class="field"><label for="label-owner">Besitzer</label><select id="label-owner" name="owner"><option value="">Alle</option>@foreach($owners as $owner)<option value="{{ $owner->id }}" @selected(request('owner')==$owner->id)>{{ $owner->name }}</option>@endforeach</select></div>
        <div class="field"><label for="label-location">Standort</label><select id="label-location" name="location"><option value="">Alle</option>@foreach($locations as $location)<option value="{{ $location->id }}" @selected(request('location')==$location->id)>{{ $location->name }}</option>@endforeach</select></div>
        <div class="field"><label for="label-format">Format</label><select id="label-format" name="format"><option value="small" @selected($format==='small')>45 × 25 mm</option><option value="large" @selected($format==='large')>60 × 30 mm</option></select></div>
        <div class="field"><label for="label-offset">Freie Felder am Anfang</label><input id="label-offset" name="offset" type="number" min="0" max="{{ $capacity-1 }}" value="{{ $offset }}"></div>
        <button class="btn btn-primary">Vorschau</button><a href="{{ route('labels.index') }}" class="btn btn-outline">Alle Exemplare</a>
    </form>
    <p class="help">A4, Skalierung 100 %, Browser-Kopf- und Fußzeilen ausschalten. Erst auf Normalpapier testen. Die Formate sind generische Raster, keine garantierte Vorlage für einen bestimmten Etikettenhersteller. Jeweils nur die aktuelle Seite drucken.</p>
    <p>{{ $copies->total() }} Exemplare · Seite {{ $copies->currentPage() }} von {{ $copies->lastPage() }}</p>
    <div class="button-row">@if($copies->previousPageUrl())<a href="{{ $copies->previousPageUrl() }}">← Zurück</a>@endif @if($copies->nextPageUrl())<a href="{{ $copies->nextPageUrl() }}">Weiter →</a>@endif</div>
    <p role="status" data-label-status></p>
</div>
<div class="label-sheet label-sheet--{{ $format }}">
    @for($i=0;$i<$offset;$i++)<div class="media-label media-label--blank" aria-hidden="true"></div>@endfor
    @foreach($copies as $copy)
        <div class="media-label"><canvas data-media-label="{{ $copy->media_id }}" aria-label="QR-Code {{ $copy->media_id }}"></canvas><div><small>Meine Bibliothek</small><strong>{{ \App\Support\MediaId::format($copy->media_id) }}</strong></div></div>
    @endforeach
</div>
@if($copies->isEmpty())<p>Keine passenden Exemplare gefunden.</p>@endif
@endsection
