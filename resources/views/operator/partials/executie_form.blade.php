<div class="section-title">
    <h2>Raportare executie</h2>
</div>

@if ($loturiInLucru->isEmpty())
    <div class="alert alert-info">Nu exista loturi in lucru pentru raportare.</div>
@else
    <form id="executie-form" method="POST" action="{{ route('operator.executie.store') }}"
        class="form-grid" data-validate>
        @csrf

        <div class="field">
            <label for="ID_Productie_executie">Lot in lucru</label>
            <select id="ID_Productie_executie" name="ID_Productie" required>
                <option value="">Selecteaza lotul</option>
                @foreach ($loturiInLucru as $lot)
                    <option value="{{ $lot->ID_Productie }}">
                        Lot #{{ $lot->ID_Productie }} - {{ $lot->produs?->Nume ?? 'Produs' }}
                        (Comanda #{{ $lot->ID_Comanda }})
                    </option>
                @endforeach
            </select>
        </div>

        <div class="form-row">
            <div class="field">
                <label for="Data_Raportare">Data raportarii</label>
                <input id="Data_Raportare" type="datetime-local" name="Data_Raportare"
                    value="{{ old('Data_Raportare', now()->format('Y-m-d\TH:i')) }}" required>
            </div>
            <div class="field">
                <label for="Timp_Prelucrare">Timp prelucrare (ore)</label>
                <input id="Timp_Prelucrare" type="number" name="Timp_Prelucrare"
                    value="{{ old('Timp_Prelucrare') }}" step="0.0001" min="0" required>
            </div>
        </div>

        <div class="form-row">
            <div class="field">
                <label for="Cantitate_Buna">Cantitate buna</label>
                <input id="Cantitate_Buna" type="number" name="Cantitate_Buna"
                    value="{{ old('Cantitate_Buna') }}" step="1" min="0" required>
            </div>
            <div class="field">
                <label for="Rebuturi">Rebuturi</label>
                <input id="Rebuturi" type="number" name="Rebuturi"
                    value="{{ old('Rebuturi', 0) }}" step="1" min="0" required>
            </div>
        </div>

        <div class="field">
            <label for="Observatii">Observatii</label>
            <textarea id="Observatii" name="Observatii" rows="2"
                maxlength="5000">{{ old('Observatii') }}</textarea>
        </div>

        <div class="section-title">
            <h3>Consum materiale</h3>
            @if ($loturiMateriale->isNotEmpty())
                <button type="button" class="btn btn-secondary btn-small" data-add-consum>
                    Adauga lot
                </button>
            @endif
        </div>

        @if ($loturiMateriale->isEmpty())
            <div class="alert alert-info">
                Nu exista loturi de material cu stoc disponibil. Raportarea se poate face fara consum.
            </div>
        @endif

        <div id="consum-loturi" class="stack"></div>

        <div class="form-actions">
            <button type="submit" class="btn btn-primary">Raporteaza executia</button>
        </div>
    </form>

    <template id="consum-lot-template">
        <div class="dynamic-row dynamic-row-wide" data-row>
            <div class="field">
                <label>Lot material</label>
                <select data-field="intrare" data-name="consumuri[__INDEX__][ID_Intrare]" required>
                    <option value="">Selecteaza lotul</option>
                    @foreach ($loturiMateriale as $intrare)
                        @php($ramas = (float) $intrare->Cantitate
                            - (float) $intrare->consumuri->sum('Cantitate_Consumata'))
                        <option value="{{ $intrare->ID_Intrare }}"
                            data-remaining="{{ $ramas }}"
                            data-unit="{{ $intrare->material?->Unitate_Masura }}">
                            {{ $intrare->material?->Nume ?? 'Material' }}
                            - Lot #{{ $intrare->ID_Intrare }}
                            ({{ $intrare->Document_Intrare ?? 'fara document' }})
                            | Disponibil: {{ number_format($ramas, 4, ',', '.') }}
                            {{ $intrare->material?->Unitate_Masura }}
                        </option>
                    @endforeach
                </select>
                <span class="lot-balance" data-lot-balance></span>
            </div>
            <div class="field">
                <label>Cantitate consumata</label>
                <input type="number" data-field="cantitate"
                    data-name="consumuri[__INDEX__][Cantitate_Consumata]"
                    step="0.0001" min="0.0001" required>
            </div>
            <div class="field">
                <label>Cantitate rebut</label>
                <input type="number" data-field="rebut"
                    data-name="consumuri[__INDEX__][Cantitate_Rebut]"
                    step="0.0001" min="0" value="0">
            </div>
            <button type="button" class="btn btn-danger btn-small" data-remove-row>
                Elimina
            </button>
        </div>
    </template>
@endif
