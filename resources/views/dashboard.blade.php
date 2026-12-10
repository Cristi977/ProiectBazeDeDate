<!DOCTYPE html>
<html lang="ro">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $roleName }} - {{ config('app.name') }}</title>
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
</head>
<body class="dashboard-page">
    <header class="dashboard-header">
        <div>
            <h1>{{ config('app.name') }}</h1>
            <p>{{ $roleName }}</p>
        </div>

        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button type="submit">Deconectare</button>
        </form>
    </header>

    <main class="dashboard-main">
        <section class="panel">
            <h2>Bun venit, {{ auth()->user()->Nume }}</h2>
            <p>Panoul pentru rolul {{ $roleName }} este in constructie.</p>
        </section>
    </main>
</body>
</html>
