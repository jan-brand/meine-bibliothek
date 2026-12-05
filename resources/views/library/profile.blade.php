@extends('layouts.app')
@section('title','Persönliche Einstellungen')
@section('content')
<h1>Persönliche Einstellungen</h1>
<div class="grid-two"><section class="panel"><h2>Profil und Darstellung</h2>
<form method="POST" action="{{ route('profile.update') }}" class="stack">@csrf @method('PUT')
<div class="field"><label for="name">Name</label><input id="name" name="name" class="input" required maxlength="255" value="{{ old('name',$user->name) }}"></div>
<div class="field"><label for="email">E-Mail</label><input id="email" name="email" type="email" class="input" required value="{{ old('email',$user->email) }}"></div>
<div class="field"><label for="profile-password">Aktuelles Passwort (nur bei E-Mail-Änderung)</label><input type="password" id="profile-password" name="current_password" class="input" autocomplete="current-password"></div>
@foreach(['theme'=>['Design',['system'=>'Systemeinstellung','light'=>'Hell','dark'=>'Dunkel']],'catalog_view'=>['Katalogansicht',['table'=>'Tabelle','covers'=>'Cover']],'catalog_sort'=>['Sortierung',['title'=>'Titel','author'=>'Autor','year'=>'Erscheinungsjahr','newest'=>'Zuletzt erfasst']],'catalog_page_size'=>['Einträge pro Seite',[20=>'20',40=>'40',60=>'60']]] as $key=>[$label,$choices])
<div class="field"><label for="{{ $key }}">{{ $label }}</label><select id="{{ $key }}" name="{{ $key }}">@foreach($choices as $value=>$text)<option value="{{ $value }}" @selected(old($key,$user->$key)==$value)>{{ $text }}</option>@endforeach</select></div>
@endforeach
<button class="btn btn-primary">Einstellungen speichern</button></form></section>
<section class="panel"><h2>Passwort ändern</h2><form method="POST" action="{{ route('profile.password') }}" class="stack">@csrf @method('PUT')
<div class="field"><label for="current">Aktuelles Passwort</label><input id="current" type="password" name="current_password" required class="input" autocomplete="current-password"></div>
<div class="field"><label for="new">Neues Passwort (mindestens 12 Zeichen)</label><input id="new" type="password" name="password" required minlength="12" maxlength="72" class="input" autocomplete="new-password"></div>
<div class="field"><label for="confirm">Neues Passwort wiederholen</label><input id="confirm" type="password" name="password_confirmation" required class="input" autocomplete="new-password"></div>
<button class="btn btn-primary">Passwort ändern</button></form></section></div>
@endsection
