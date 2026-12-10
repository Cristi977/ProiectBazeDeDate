<!DOCTYPE html>
<html lang="ro">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Panou') - {{ config('app.name') }}</title>
    <link rel="stylesheet" href="{{ asset('css/variables.css') }}">
    <link rel="stylesheet" href="{{ asset('css/layout.css') }}">
    <link rel="stylesheet" href="{{ asset('css/tables.css') }}">
    <link rel="stylesheet" href="{{ asset('css/components.css') }}">
    <link rel="stylesheet" href="{{ asset('css/alerts.css') }}">
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
</head>
<body class="@yield('bodyClass', 'app-page')">
    @auth
        @include('partials.navbar')
    @endauth

    <main class="@yield('mainClass', 'app-main')">
        @auth
            @include('partials.flash')
        @endauth
        @yield('content')
    </main>

    <script src="{{ asset('js/ui.js') }}" defer></script>
    @stack('scripts')
</body>
</html>
