@extends('layouts.app')
@section('title','Übersicht')
@section('content')
<div class="page-heading"><div><p class="eyebrow">Die gemeinsame Sammlung</p><h1>Bibliotheksübersicht</h1></div><a class="btn btn-primary" href="{{ route('books.create') }}">Buch hinzufügen</a></div>
<div class="stats-grid">@foreach($counts as $label=>$count)<section class="panel"><p class="eyebrow">{{ $label }}</p><strong class="stat-number">{{ $count }}</strong></section>@endforeach</div>
<div class="grid-two" style="margin-top:20px">
<section class="panel"><h2>DDC-Verteilung</h2>@foreach($distribution as $item)<div class="stat-row"><a href="{{ route('books.index',['classification'=>$item['class']->id]) }}">{{ $item['class']->code }} · {{ $item['class']->name }}</a><span>{{ $item['count'] }}</span><progress max="{{ max(1,$counts['Buchausgaben']) }}" value="{{ $item['count'] }}" aria-label="{{ $item['class']->name }}"></progress></div>@endforeach</section>
<section class="panel"><h2>Zuletzt erfasst</h2>@forelse($recent as $book)<p><a class="book-title" href="{{ route('books.show',$book) }}">{{ $book->title }}</a></p>@empty<p>Noch keine Bücher.</p>@endforelse</section></div>
<div class="grid-two" style="margin-top:20px">
@foreach(['Exemplare nach Besitzer'=>[$owners,'owner'],'Exemplare nach Standort'=>[$locations,'location']] as $heading=>[$items,$filter])
<section class="panel"><h2>{{ $heading }}</h2>
@forelse($items as $item)<div class="stat-row"><a href="{{ route('books.index',[$filter=>$item->id]) }}">{{ $item->name }}</a><span>{{ $item->active_copies_count }}</span><progress max="{{ max(1,$counts['Exemplare']) }}" value="{{ $item->active_copies_count }}" aria-label="{{ $item->name }}"></progress></div>@empty<p>Keine Einträge.</p>@endforelse
</section>@endforeach
</div>
<div class="grid-two" style="margin-top:20px">
<section class="panel"><h2>Erscheinungsjahrzehnte</h2>@forelse($years as $year)<div class="stat-row"><span>{{ $year->decade }}–{{ $year->decade+9 }}</span><span>{{ $year->total }}</span><progress max="{{ max(1,$counts['Buchausgaben']) }}" value="{{ $year->total }}"></progress></div>@empty<p>Keine Erscheinungsjahre erfasst.</p>@endforelse<p class="help">Ohne Jahresangabe: {{ $counts['Buchausgaben']-$years->sum('total') }}</p></section>
<section class="panel"><h2>Lesefortschritt</h2>@foreach($reading as $reader)<h3>{{ $reader['name'] }}</h3>
@foreach(['unread'=>'Ungelesen','reading'=>'Wird gelesen','finished'=>'Gelesen','abandoned'=>'Abgebrochen'] as $key=>$label)<div class="stat-row"><span>{{ $label }}</span><span>{{ $reader['statuses'][$key] ?? 0 }}</span><progress max="{{ max(1,$counts['Buchausgaben']) }}" value="{{ $reader['statuses'][$key] ?? 0 }}"></progress></div>@endforeach
<p class="help">Ohne Status: {{ $reader['untracked'] }}</p>@endforeach</section>
</div>
<div class="grid-two" style="margin-top:20px">
<section class="panel"><h2>Medientypen</h2>@forelse($types as $type)<div class="stat-row"><a href="{{ route('books.index',['media_type'=>$type->media_type]) }}">{{ \App\Support\MediaTypes::LABELS[$type->media_type] ?? $type->media_type }}</a><span>{{ $type->total }}</span><progress max="{{ max(1,$counts['Buchausgaben']) }}" value="{{ $type->total }}"></progress></div>@empty<p>Noch keine Medien.</p>@endforelse</section>
<section class="panel"><h2>Datenbestand im Überblick</h2>@foreach($quality as $label=>$total)<div class="reading-row"><span>{{ $label }}</span><strong>{{ $total }}</strong></div>@endforeach<p class="help">Fehlende Angaben sind nicht zwingend Fehler, etwa bei historischen Werken ohne ISBN oder digitalen Medien.</p><a href="{{ route('books.index',['availability'=>'no_copies']) }}">Medien ohne physische Exemplare ansehen</a></section>
</div>
@endsection
