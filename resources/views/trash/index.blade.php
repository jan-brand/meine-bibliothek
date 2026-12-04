@extends('layouts.app')
@section('title', 'Papierkorb')
@section('content')
<div class="page-heading"><div><p class="eyebrow">Verwaltung</p><h1>Papierkorb</h1><p class="subtitle">Gelöschte Datensätze bleiben wiederherstellbar.</p></div></div>
<section class="panel">
    <h2>Buchausgaben</h2>
    <p class="help">Beim Wiederherstellen erscheinen auch die zuvor aktiven Exemplare wieder. Bereits einzeln entfernte Exemplare bleiben im Papierkorb.</p>
    @forelse ($books as $book)
        <div class="reading-row">
            <span>{{ $book->title }} <small>{{ $book->deleted_at->format('d.m.Y H:i') }}</small></span>
            <form method="POST" action="{{ route('trash.books.restore', $book->id) }}">
                @csrf
                <button class="btn btn-outline btn-sm"><x-icon name="restore" /> Wiederherstellen</button>
            </form>
        </div>
    @empty
        <p class="muted">Keine gelöschten Buchausgaben.</p>
    @endforelse
    {{ $books->withQueryString()->links() }}
</section>
<section class="panel">
    <h2>Einzelne Exemplare</h2>
    @forelse ($copies as $copy)
        <div class="reading-row">
            <span>{{ $copy->book->title }} · Exemplar #{{ $copy->id }} <small>{{ $copy->deleted_at->format('d.m.Y H:i') }}</small></span>
            <form method="POST" action="{{ route('trash.copies.restore', $copy->id) }}">
                @csrf
                <button class="btn btn-outline btn-sm"><x-icon name="restore" /> Wiederherstellen</button>
            </form>
        </div>
    @empty
        <p class="muted">Keine einzeln gelöschten Exemplare aktiver Buchausgaben.</p>
    @endforelse
    {{ $copies->withQueryString()->links() }}
</section>
@endsection
