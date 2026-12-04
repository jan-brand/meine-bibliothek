<!doctype html>
<html lang="de">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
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
                <a href="{{ route('books.index') }}"><x-icon name="books" /> Katalog</a>
                <a href="{{ route('books.create') }}"><x-icon name="plus" /> Buch hinzufügen</a>
                <a href="{{ route('settings.catalog') }}"><x-icon name="settings" /> Verwaltung</a>
                <a href="{{ route('trash.index') }}"><x-icon name="trash" /> Papierkorb</a>
                <form action="{{ route('logout') }}" method="POST">
                    @csrf
                    <button class="nav-button" type="submit"><x-icon name="logout" /> Abmelden</button>
                </form>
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
</main>
</body>
</html>
