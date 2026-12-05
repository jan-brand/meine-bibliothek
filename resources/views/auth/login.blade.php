@extends('layouts.app')

@section('title', 'Anmelden')

@section('content')
<div class="auth-shell">
    <section class="panel auth-card">
        <p class="eyebrow">Bibliotheca privata</p>
        <h1>Willkommen zurück.</h1>
        <p class="subtitle" style="margin-bottom:26px">Melde dich an, um eure gemeinsame Sammlung zu verwalten.</p>
        <form action="{{ route('login.attempt') }}" method="POST" class="stack">
            @csrf
            <div class="field">
                <label for="email">E-Mail-Adresse</label>
                <input class="input" type="email" id="email" name="email" value="{{ old('email') }}" autocomplete="username" required autofocus>
            </div>
            <div class="field">
                <label for="password">Passwort</label>
                <input class="input" type="password" id="password" name="password" autocomplete="current-password" required>
            </div>
            <label style="display:flex;align-items:center;gap:8px;font-size:.84rem">
                <input type="checkbox" name="remember" value="1"> Angemeldet bleiben
            </label>
            <button type="submit" class="btn btn-primary">Anmelden</button>
        </form>
        <p class="help">Zugänge werden von der Bibliotheksverwaltung eingerichtet. Es gibt keine öffentliche Registrierung.</p>
    </section>
</div>
@endsection
