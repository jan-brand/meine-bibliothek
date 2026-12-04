@extends('layouts.app')
@section('title','Inventur')
@section('content')
<h1>Inventur</h1><section class="panel"><h2>Neue Bestandsprüfung</h2><form method="POST" action="{{ route('inventory.store') }}" class="stack">@csrf
<div class="field"><label for="name">Bezeichnung</label><input id="name" name="name" class="input" required></div><div class="field"><label for="location_id">Standort</label><select name="location_id" id="location_id" required>@foreach($locations as $location)<option value="{{ $location->id }}">{{ $location->name }}</option>@endforeach</select></div><button class="btn btn-primary">Inventur starten</button></form></section>
<section class="panel">@forelse($sessions as $s)<p><a class="book-title" href="{{ route('inventory.show',$s->id) }}">{{ $s->name }}</a> · {{ $s->location }} · {{ $s->closed_at?'Abgeschlossen':'Offen' }}</p>@empty<p>Keine Inventuren.</p>@endforelse{{ $sessions->links() }}</section>
@endsection
