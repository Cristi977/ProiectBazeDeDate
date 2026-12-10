@php
    $dashboardRoute = match (auth()->user()->rol?->Nume) {
        'Administrator' => 'admin.dashboard',
        'Inginer_Productie' => 'inginer.dashboard',
        'Manager_Comenzi' => 'manager.dashboard',
        'Operator_Productie' => 'operator.dashboard',
        default => 'login',
    };
@endphp

<header class="navbar">
    <a class="brand" href="{{ route($dashboardRoute) }}">
        <span class="brand-mark">MES</span>
        {{ config('app.name') }}
    </a>

    <div class="navbar-user">
        <span class="role-badge">{{ auth()->user()->rol?->Nume }}</span>
        <span class="user-name">{{ auth()->user()->Nume }}</span>
        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button type="submit" class="btn btn-secondary btn-small">Deconectare</button>
        </form>
    </div>
</header>
