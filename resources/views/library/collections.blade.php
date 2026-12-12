@extends('layouts.app')
@section('title','Reihen und Sammlungen')
@section('content')
<h1>Reihen und Sammlungen</h1>
<section class="panel"><h2>Neu anlegen</h2><form method="POST" action="{{ route('collections.store') }}" class="stack">@csrf
<div class="field"><label for="kind">Typ</label><select id="kind" name="kind"><option value="series">Buchreihe</option><option value="collection">Sammlung</option></select></div>
<div class="field"><label for="name">Name</label><input class="input" id="name" name="name" required maxlength="255"></div>
<div class="field"><label for="description">Beschreibung</label><textarea id="description" name="description"></textarea></div><button class="btn btn-primary">Anlegen</button></form></section>
<section class="panel">@forelse($collections as $c)<p><a class="book-title" href="{{ route('collections.show',$c) }}">{{ $c->name }}</a> · {{ $c->kind==='series'?'Reihe':'Sammlung' }} · {{ $c->books_count }} Bücher</p>@empty<p>Noch keine Sammlungen.</p>@endforelse{{ $collections->links() }}</section>
@endsection
