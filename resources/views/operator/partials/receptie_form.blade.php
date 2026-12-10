<div class="section-title">
    <h2>Receptie produs finit</h2>
</div>

@php
    $loturiReceptionabile = $loturiFinalizate->filter(
        fn ($lot) => (int) $lot->receptii->sum('Cantitate') < (int) $lot->Cantitate_Planificata
    );
@endphp

@if ($loturiReceptionabile->isEmpty())
    <div class="alert alert-info">
        Nu exista loturi finalizate cu cantitate ramasa de receptionat.
    </div>
@else
    <form method="POST" action="{{ route('operator.receptie.store') }}"
        class="form-grid" data-validate>
        @csrf

        <div class="field">
            <label for="ID_Productie_receptie">Lot finalizat</label>
            <select id="ID_Productie_receptie" name="ID_Productie" required>
                <option value="">Selecteaza lotul</option>
                @foreach ($loturiReceptionabile as $lot)
                    @php($receptat = (int) $lot->receptii->sum('Cantitate'))
                    <option value="{{ $lot->ID_Productie }}">
                        Lot #{{ $lot->ID_Productie }} - {{ $lot->produs?->Nume ?? 'Produs' }}
                        (receptionat {{ $receptat }} / {{ $lot->Cantitate_Planificata }})
                    </option>
                @endforeach
            </select>
        </div>

        <div class="field">
            <label for="Cantitate_receptie">Cantitate receptionata</label>
            <input id="Cantitate_receptie" type="number" name="Cantitate"
                value="{{ old('Cantitate') }}" step="1" min="1" required>
        </div>

        <div class="form-actions">
            <button type="submit" class="btn btn-success">Inregistreaza receptia</button>
        </div>
    </form>
@endif
