@extends('layouts.app')
@section('title','Normdaten')
@section('content')
<h1>Personen und Normdaten</h1>
<form class="inline-form" method="GET"><div class="field"><label for="q">Name oder Schlagwort</label><input id="q" class="input" name="q" value="{{ request('q') }}"></div><button class="btn btn-primary">Suchen</button></form>
<div class="grid-two" style="margin-top:20px"><section class="panel"><h2>Personen</h2>@forelse($people as $person)<p><a class="book-title" href="{{ route('authorities.show',$person) }}">{{ $person->name }}</a> · {{ $person->books_count }} Bücher @if($person->gnd_id)<small>GND {{ $person->gnd_id }}</small>@endif</p>@empty<p>Keine Personen.</p>@endforelse{{ $people->links() }}</section>
<section class="panel"><h2>Schlagwort-Normdaten</h2>@foreach($keywords as $keyword)<details class="note"><summary>{{ $keyword->name }}</summary><a href="https://lobid.org/gnd/search?q={{ urlencode($keyword->name) }}" target="_blank" rel="noopener noreferrer">In der GND suchen</a><form method="POST" action="{{ route('authorities.keyword',$keyword) }}" class="stack">@csrf @method('PUT')<div class="field"><label for="gnd-{{ $keyword->id }}">GND-ID</label><input class="input" id="gnd-{{ $keyword->id }}" name="gnd_id" value="{{ $keyword->gnd_id }}"><x-gnd-search kind="keyword" :query="$keyword->name" /></div><button class="btn btn-outline">Speichern</button></form></details>@endforeach<p class="help">Bis zu 50 Schlagwörter; Suche zum Eingrenzen verwenden.</p></section></div>
@endsection
