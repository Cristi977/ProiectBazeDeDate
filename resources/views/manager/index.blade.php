@extends('layouts.app')

@section('title', 'Manager comenzi')

@section('content')
    <div class="page-header">
        <div>
            <h1>Comenzi si livrari</h1>
            <p>Inregistrare comenzi, urmarire productie, livrare si alerte de materiale.</p>
        </div>
    </div>

    <div class="stack">
        <div class="card">
            @include('manager.partials.comanda_form')
        </div>
        <div class="card">
            @include('manager.partials.comenzi_table')
        </div>
        <div class="card">
            @include('manager.partials.alerte_panel')
        </div>
    </div>
@endsection

@push('scripts')
    <script src="{{ asset('js/manager.js') }}" defer></script>
@endpush
