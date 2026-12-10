<!DOCTYPE html>
<html lang="ro">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Autentificare - {{ config('app.name') }}</title>
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
</head>
<body class="auth-page">
    <main class="auth-card">
        <h1>{{ config('app.name') }}</h1>
        <p class="auth-subtitle">Autentificare</p>

        @if ($errors->any())
            <div class="alert alert-error" role="alert">
                {{ $errors->first() }}
            </div>
        @endif

        <form method="POST" action="{{ route('login.attempt') }}" class="auth-form">
            @csrf

            <label for="Email">Email</label>
            <input id="Email" type="email" name="Email" value="{{ old('Email') }}"
                required autofocus autocomplete="username">

            <label for="password">Parola</label>
            <input id="password" type="password" name="password"
                required autocomplete="current-password">

            <button type="submit">Autentificare</button>
        </form>
    </main>
</body>
</html>
