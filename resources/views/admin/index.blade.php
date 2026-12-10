@extends('layouts.app')

@section('title', 'Administrator')

@section('content')
    <div class="page-header">
        <div>
            <h1>Administrare</h1>
            <p>Gestionarea utilizatorilor, rolurilor si starii conturilor.</p>
        </div>
    </div>

    <div class="tabs" role="tablist">
        <button type="button" class="tab-button is-active" data-tab="utilizatori"
            aria-selected="true">Utilizatori</button>
        <button type="button" class="tab-button" data-tab="roluri"
            aria-selected="false">Roluri</button>
    </div>

    <section class="tab-panel" data-panel="utilizatori">
        <div class="grid-2">
            <div class="card">
                @include('admin.partials.user_form')
            </div>
            <div class="card">
                @include('admin.partials.user_table')
            </div>
        </div>
    </section>

    <section class="tab-panel" data-panel="roluri" hidden>
        <div class="card">
            <div class="section-title">
                <h2>Roluri disponibile</h2>
            </div>
            <div class="table-wrap">
                <table>
                    <thead>
                        <tr>
                            <th>Rol</th>
                            <th>Descriere</th>
                            <th class="numeric">Utilizatori</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($roluri as $rol)
                            <tr>
                                <td>{{ $rol->Nume }}</td>
                                <td>{{ $rol->Descriere ?? '-' }}</td>
                                <td class="numeric">{{ $rol->utilizatori_count }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="3" class="empty-state">Nu exista roluri.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </section>
@endsection
