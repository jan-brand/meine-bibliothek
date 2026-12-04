@extends('layouts.app')
@section('title','Übersicht')
@section('content')
<div class="page-heading"><div><p class="eyebrow">Die gemeinsame Sammlung</p><h1>Bibliotheksübersicht</h1></div><a class="btn btn-primary" href="{{ route('books.create') }}">Buch hinzufügen</a></div>
<div class="stats-grid">@foreach($counts as $label=>$count)<section class="panel"><p class="eyebrow">{{ $label }}</p><strong class="stat-number">{{ $count }}</strong></section>@endforeach</div>
<div class="grid-two" style="margin-top:20px">
<section class="panel"><h2>DDC-Verteilung</h2>@foreach($distribution as $item)<div class="stat-row"><a href="{{ route('books.index',['classification'=>$item['class']->id]) }}">{{ $item['class']->code }} · {{ $item['class']->name }}</a><span>{{ $item['count'] }}</span><progress max="{{ max(1,$counts['Buchausgaben']) }}" value="{{ $item['count'] }}" aria-label="{{ $item['class']->name }}"></progress></div>@endforeach</section>
<section class="panel"><h2>Zuletzt erfasst</h2>@forelse($recent as $book)<p><a class="book-title" href="{{ route('books.show',$book) }}">{{ $book->title }}</a></p>@empty<p>Noch keine Bücher.</p>@endforelse</section></div>
@endsection
