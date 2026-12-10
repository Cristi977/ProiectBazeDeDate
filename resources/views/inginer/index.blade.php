@extends('layouts.app')

@section('title', 'Inginer productie')

@section('content')
    <div class="page-header">
        <div>
            <h1>Catalog tehnologic</h1>
            <p>Produse, retete, trasee de prelucrare si intrari de materiale.</p>
        </div>
    </div>

    <div class="tabs" role="tablist">
        <button type="button" class="tab-button is-active" data-tab="produse"
            aria-selected="true">Produse</button>
        <button type="button" class="tab-button" data-tab="materiale"
            aria-selected="false">Materiale si loturi</button>
    </div>

    <section class="tab-panel" data-panel="produse">
        <div class="grid-2">
            <div class="card">
                @include('inginer.partials.produs_form')
            </div>
            <div class="card">
                @include('inginer.partials.produse_table')
            </div>
        </div>
    </section>

    <section class="tab-panel" data-panel="materiale" hidden>
        @include('inginer.partials.materiale_panel')
    </section>
@endsection

@push('scripts')
    <script src="{{ asset('js/inginer.js') }}" defer></script>
@endpush
