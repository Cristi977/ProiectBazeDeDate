@extends('layouts.app')

@section('title', 'Operator productie')

@section('content')
    <div class="page-header">
        <div>
            <h1>Atelier de productie</h1>
            <p>Raportare executie pe pas curent, consum de materiale si receptie produs finit.</p>
        </div>
    </div>

    <div class="stack">
        <div class="card">
            @include('operator.partials.loturi_lista')
        </div>

        <div class="grid-2">
            <div class="card">
                @include('operator.partials.executie_form')
            </div>
            <div class="card">
                @include('operator.partials.receptie_form')
            </div>
        </div>
    </div>
@endsection

@push('scripts')
    <script src="{{ asset('js/operator.js') }}" defer></script>
@endpush
