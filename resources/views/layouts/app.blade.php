<!doctype html>
<html lang="de" data-theme="{{ auth()->user()?->theme ?? 'system' }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="theme-color" content="#243e35">
    <link rel="manifest" href="{{ asset('manifest.webmanifest') }}">
    <link rel="icon" href="{{ asset('library-icon.svg') }}">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <link rel="apple-touch-icon" href="{{ asset('apple-touch-icon.png') }}">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Katalog') · {{ config('app.name', 'Meine Bibliothek') }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body>
<a class="skip-link" href="#main-content">Zum Inhalt springen</a>
<header class="site-header">
    <div class="site-header__inner">
        <a class="brand" href="{{ route('books.index') }}"><span class="brand-symbol">❦</span> Meine Bibliothek</a>
        @auth
            <button type="button" class="mobile-menu" data-menu-toggle aria-expanded="false" aria-controls="main-nav"><x-icon name="list" /> Menü</button>
            <nav id="main-nav" class="nav-links" aria-label="Hauptnavigation">
                <a href="{{ route('dashboard') }}" @if(request()->routeIs('dashboard')) aria-current="page" @endif>Übersicht</a>
                <a href="{{ route('books.index') }}" @if(request()->routeIs('books.index','books.show','books.edit')) aria-current="page" @endif><x-icon name="books" /> Katalog</a>
                <a href="{{ route('books.create') }}" @if(request()->routeIs('books.create')) aria-current="page" @endif><x-icon name="plus" /> Erfassen</a>
                <details class="nav-group" data-nav-group>
                    <summary @class(['nav-active'=>request()->routeIs('collections.*','authorities.*','wishes.*')])>Sammlung</summary>
                    <div class="nav-group__items">
                        <a href="{{ route('collections.index') }}" @if(request()->routeIs('collections.*')) aria-current="page" @endif>Reihen und Sammlungen</a>
                        <a href="{{ route('authorities.index') }}" @if(request()->routeIs('authorities.*')) aria-current="page" @endif>Normdaten</a>
                        <a href="{{ route('wishes.index') }}" @if(request()->routeIs('wishes.*')) aria-current="page" @endif>Wunschliste</a>
                    </div>
                </details>
                <details class="nav-group" data-nav-group>
                    <summary @class(['nav-active'=>request()->routeIs('loans.*','inventory.*','labels.*')])>Bestand</summary>
                    <div class="nav-group__items">
                        <a href="{{ route('loans.index') }}" @if(request()->routeIs('loans.*')) aria-current="page" @endif>Ausleihen</a>
                        <a href="{{ route('labels.index') }}" @if(request()->routeIs('labels.*')) aria-current="page" @endif>Medien-ID-Etiketten</a>
                        <a href="{{ route('inventory.index') }}" @if(request()->routeIs('inventory.*')) aria-current="page" @endif>Inventur</a>
                    </div>
                </details>
                <details class="nav-group" data-nav-group>
                    <summary @class(['nav-active'=>request()->routeIs('settings.*','system.*','activity.*','classifications.*','imports.*','trash.*','profile.*')])><x-icon name="settings" /> Verwaltung</summary>
                    <div class="nav-group__items">
                        <a href="{{ route('settings.catalog') }}">Bibliotheksverwaltung</a>
                        <a href="{{ route('classifications.index') }}">Klassifikationen</a>
                        <a href="{{ route('imports.index') }}">Massenimport</a>
                        <a href="{{ route('activity.index') }}">Aktivitätsprotokoll</a>
                        <a href="{{ route('system.health') }}">Systemdiagnose</a>
                        <a href="{{ route('trash.index') }}"><x-icon name="trash" /> Papierkorb</a>
                        <a href="{{ route('profile.index') }}">Mein Profil</a>
                        <form action="{{ route('logout') }}" method="POST">@csrf<button class="nav-button" type="submit"><x-icon name="logout" /> Abmelden</button></form>
                    </div>
                </details>
            </nav>
        @endauth
    </div>
</header>
<main class="container" id="main-content">
    @if (session('success'))
        <div class="flash" role="status">{{ session('success') }}</div>
    @endif
    @if ($errors->any())
        <div class="errors" role="alert">
            <strong>Bitte überprüfe deine Angaben:</strong>
            <ul>@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
        </div>
    @endif
    @yield('content')
    <div class="pwa-install" data-pwa-help><button type="button" class="btn btn-outline" data-install-app hidden>App installieren</button><details><summary>Als App nutzen</summary><p>Android: In Chrome oder Edge im Browsermenü „App installieren“ bzw. „Zum Startbildschirm hinzufügen“ wählen. iPhone/iPad: In Safari auf Teilen und „Zum Home-Bildschirm“ tippen. Eine vertrauenswürdige HTTPS-Verbindung und ein erreichbarer Server sind erforderlich.</p></details></div>
</main>
@auth<nav class="app-shortcuts" aria-label="App-Schnellzugriff"><a href="{{ route('dashboard') }}">Übersicht</a><a href="{{ route('books.index') }}">Katalog</a><a href="{{ route('books.create') }}"><x-icon name="plus" /> Erfassen</a><a href="{{ route('profile.index') }}">Profil</a></nav>@endauth
</body>
</html>
