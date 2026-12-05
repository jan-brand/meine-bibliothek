@extends('layouts.app')
@section('title','Wunschliste')
@section('content')
<h1>Gemeinsame Wunschliste</h1><section class="panel"><form method="POST" action="{{ route('wishes.store') }}" class="form-grid">@csrf
@foreach(['title'=>'Titel','author'=>'Autor','isbn'=>'ISBN','note'=>'Notiz'] as $key=>$label)<div class="field"><label for="{{ $key }}">{{ $label }}</label><input id="{{ $key }}" name="{{ $key }}" class="input" value="{{ old($key) }}" @if($key==='title') required @endif></div>@endforeach<button class="btn btn-primary">Wunsch hinzufügen</button></form></section>
<section class="panel">@forelse($items as $item)<div class="note"><h3>{{ $item->title }}</h3><p>{{ $item->author }} · {{ $item->isbn13 }} · {{ $item->requester }}</p><p>{{ $item->note }}</p>@if($item->book_id)<a href="{{ route('books.index',['q'=>$item->isbn13 ?: $item->title]) }}">Im Bestand verknüpft</a>@else<a class="btn btn-outline" href="{{ route('books.create',['isbn'=>$item->isbn13,'title'=>$item->title]) }}">Buch erfassen</a><form method="POST" class="inline-form" action="{{ route('wishes.fulfill',$item->id) }}">@csrf<div class="field"><label for="wish-{{ $item->id }}">Vorhandene Buch-ID</label><input id="wish-{{ $item->id }}" class="input" type="number" name="book_id" required></div><button class="btn btn-outline">Verknüpfen</button></form>@endif
<form method="POST" action="{{ route('wishes.destroy',$item->id) }}">@csrf @method('DELETE')<button class="btn btn-danger btn-sm">Entfernen</button></form></div>@empty<p>Keine Wünsche.</p>@endforelse{{ $items->links() }}</section>
@endsection
