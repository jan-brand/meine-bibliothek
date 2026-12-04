@extends('layouts.app')
@section('title','Ausleihen')
@section('content')
<h1>Ausleihverwaltung</h1>
<section class="panel"><h2>Exemplar verleihen</h2><form method="POST" action="{{ route('loans.store') }}" class="form-grid">@csrf
<div class="field"><label for="media_id">Medien-ID</label><input id="media_id" name="media_id" class="input" required maxlength="7" value="{{ old('media_id',request('media_id')) }}"></div>
<div class="field"><label for="borrower">Entliehen von</label><input id="borrower" name="borrower" class="input" required maxlength="255" value="{{ old('borrower') }}"></div>
<div class="field"><label for="due_on">Rückgabefrist</label><input id="due_on" name="due_on" class="input" type="date"></div><button class="btn btn-primary">Ausleihe erfassen</button></form></section>
<section class="panel"><h2>Ausleihen und Historie</h2>@forelse($loans as $loan)<div class="note"><strong>{{ $loan->title }} · {{ \App\Support\MediaId::format($loan->media_id) }}</strong><p>{{ $loan->borrower }} · {{ $loan->loaned_on }} · Frist: {{ $loan->due_on ?? 'offen' }}</p>
@if($loan->returned_on)<p>Zurückgegeben: {{ $loan->returned_on }}</p>@else @if($loan->due_on && $loan->due_on < today()->toDateString())<p class="eyebrow">Überfällig</p>@endif<form method="POST" action="{{ route('loans.return',$loan->id) }}">@csrf<button class="btn btn-outline">Rückgabe erfassen</button></form>@endif</div>@empty<p>Keine Ausleihen.</p>@endforelse{{ $loans->links() }}</section>
@endsection
