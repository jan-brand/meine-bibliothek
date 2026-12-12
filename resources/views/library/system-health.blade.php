@extends('layouts.app')
@section('title','Systemdiagnose')
@section('content')
<div class="page-heading"><div><p class="eyebrow">Verwaltung</p><h1>Systemdiagnose</h1><p class="subtitle">Lokale Funktions- und Sicherheitsprüfungen. Keine Zugangsdaten oder Schlüssel werden angezeigt.</p></div><a class="btn btn-outline" href="{{ route('settings.catalog') }}">Zurück</a></div>
<section class="panel"><h2>Systemstatus</h2>@foreach($checks as $check)<div class="reading-row"><div><strong>{{ $check['label'] }}</strong><p class="help">{{ $check['detail'] }}</p></div><span>{{ $check['ok']?'OK':'Prüfen' }}</span></div>@endforeach</section>
<section class="panel"><h2>Lokale Sicherungen</h2>@foreach($archives as $archive)<div class="reading-row"><div><strong>{{ $archive['label'] }}</strong><p>{{ $archive['last'] }} · {{ $archive['count'] }} Dateien</p></div><span>{{ $archive['recent']?'Aktuell':'Prüfen' }}</span></div>@endforeach<p class="help">Dateizeit und Anzahl sind keine erneute Integritätsprüfung. Sicherungen können über die Kommandozeile überprüft werden.</p></section>
@endsection
