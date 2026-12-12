@extends('layouts.app')
@section('title','Aktivitätsprotokoll')
@section('content')
<h1>Aktivitätsprotokoll</h1>
<section class="panel"><form method="GET" class="inline-form"><div class="field"><label for="type">Bereich</label><select id="type" name="type"><option value="">Alle Bereiche</option>@foreach($types as $key=>$name)<option value="{{ $key }}" @selected(request('type')===$key)>{{ $name }}</option>@endforeach</select></div>
<div class="field"><label for="action">Vorgang</label><select id="action" name="action"><option value="">Alle Vorgänge</option>@foreach(['created'=>'Angelegt','updated'=>'Bearbeitet','deleted'=>'Entfernt','restored'=>'Wiederhergestellt'] as $key=>$name)<option value="{{ $key }}" @selected(request('action')===$key)>{{ $name }}</option>@endforeach</select></div><button class="btn btn-primary">Filtern</button></form></section>
<section class="panel">@forelse($logs as $log)<details class="note"><summary>{{ $types[$log->entity_type] }} #{{ $log->entity_id }} · {{ ['created'=>'Angelegt','updated'=>'Bearbeitet','deleted'=>'Entfernt','restored'=>'Wiederhergestellt'][$log->action] ?? $log->action }}</summary><p class="help">{{ $log->actor ?? 'System' }} · {{ $log->created_at }}</p><pre style="white-space:pre-wrap;overflow-wrap:anywhere">{{ json_encode(json_decode($log->changes,true),JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE) }}</pre></details>@empty<p>Keine Aktivitäten.</p>@endforelse{{ $logs->links() }}</section>
@endsection
