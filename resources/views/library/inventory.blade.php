@extends('layouts.app')
@section('title',$inventory->name)
@section('content')
<h1>{{ $inventory->name }}</h1><p>{{ $seen }} von {{ $total }} bestätigt · {{ $total-$seen }} nicht bestätigt</p><progress max="{{ max(1,$total) }}" value="{{ $seen }}" aria-label="Inventurfortschritt"></progress>
@if(!$inventory->closed_at)<section class="panel"><form method="POST" action="{{ route('inventory.mark',$inventory->id) }}" class="inline-form">@csrf<div class="field"><label for="media_id">Medien-ID eingeben</label><input id="media_id" name="media_id" class="input" required maxlength="7" autofocus autocomplete="off"></div><button class="btn btn-primary">Bestätigen</button></form><form method="POST" action="{{ route('inventory.close',$inventory->id) }}" onsubmit="return confirm('Inventur abschließen?')">@csrf<button class="btn btn-outline">Abschließen</button></form></section>@endif
<section class="panel">@foreach($items as $item)<p>{{ $item->seen_at?'Bestätigt':'Nicht bestätigt' }} · {{ \App\Support\MediaId::format($item->media_id) }} · {{ $item->title }}</p>@endforeach{{ $items->links() }}</section>
@endsection
