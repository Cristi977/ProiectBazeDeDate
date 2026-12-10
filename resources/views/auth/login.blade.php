@extends('layouts.app')

@section('title', 'Autentificare')
@section('bodyClass', 'auth-page')
@section('mainClass', 'auth-card')

@section('content')
    <h1>{{ config('app.name') }}</h1>
    <p class="auth-subtitle">Autentificare in sistemul de productie</p>

    @if ($errors->any())
        <div class="alert alert-error" role="alert">
            {{ $errors->first() }}
        </div>
    @endif

    <form method="POST" action="{{ route('login.attempt') }}" class="auth-form">
        @csrf

        <div class="field">
            <label for="Email">Email</label>
            <input id="Email" type="email" name="Email" value="{{ old('Email') }}"
                required autofocus autocomplete="username">
        </div>

        <div class="field">
            <label for="password">Parola</label>
            <input id="password" type="password" name="password"
                required autocomplete="current-password">
        </div>

        <button type="submit" class="btn btn-primary">Autentificare</button>
    </form>
@endsection
