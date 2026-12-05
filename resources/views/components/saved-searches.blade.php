<details class="panel" style="margin-bottom:16px"><summary>Meine Recherchevorlagen</summary>
@forelse($savedSearches as $search)
<div class="button-row" style="margin:8px 0"><a href="{{ route('books.index',json_decode($search->filters,true)) }}">{{ $search->name }}</a>
<form method="POST" action="{{ route('searches.destroy',$search->id) }}">@csrf @method('DELETE')<button class="btn btn-outline btn-sm">Entfernen</button></form></div>
@empty<p class="help">Noch keine persönlichen Vorlagen.</p>@endforelse
<form method="POST" action="{{ route('searches.store') }}" class="inline-form">@csrf
@foreach(\App\Http\Controllers\SavedSearchController::KEYS as $key)
@php($value = request($key, $key==='view'?$catalogView:($key==='sort'?$catalogSort:null)))
@if(is_scalar($value) && $value!=='')<input type="hidden" name="filters[{{ $key }}]" value="{{ $value }}">@endif
@endforeach
<div class="field"><label for="search-name">Aktuelle Suche speichern als</label><input id="search-name" name="name" class="input" required maxlength="120"></div><button class="btn btn-outline">Vorlage speichern</button></form>
</details>
