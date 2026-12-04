@extends('layouts.app')
@section('title',$collection->name)
@section('content')
<div class="page-heading"><div><p class="eyebrow">{{ $collection->kind==='series'?'Buchreihe':'Sammlung' }}</p><h1>{{ $collection->name }}</h1><p>{{ $collection->description }}</p></div><a class="btn btn-outline" href="{{ route('collections.index') }}">Zurück</a></div>
<section class="panel"><form class="stack" method="POST" action="{{ route('collections.attach',$collection) }}">@csrf<div class="field"><label for="book_id">Buch</label><select id="book_id" name="book_id" required><option value="">Bitte wählen</option>@foreach($choices as $choice)<option value="{{ $choice->id }}">{{ $choice->title }}</option>@endforeach</select></div><div class="field"><label for="volume">Band / Nummer (optional)</label><input class="input" id="volume" name="volume" maxlength="80"></div><button class="btn btn-primary">Zuordnen</button></form></section>
<section class="panel">@forelse($books as $book)<div class="reading-row"><div><a class="book-title" href="{{ route('books.show',$book) }}">{{ $book->title }}</a><p>{{ $book->pivot->volume }}</p></div><form method="POST" action="{{ route('collections.detach',[$collection,$book]) }}">@csrf @method('DELETE')<button class="btn btn-outline">Zuordnung entfernen</button></form></div>@empty<p>Keine Bücher zugeordnet.</p>@endforelse{{ $books->links() }}</section>
@endsection
