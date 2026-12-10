<div class="section-title">
    <h2>Comanda noua</h2>
</div>

@if ($produse->isEmpty())
    <div class="alert alert-info">
        Nu exista produse active. Adaugati produse din catalogul tehnologic inainte de a crea comenzi.
    </div>
@else
    <form id="comanda-form" method="POST" action="{{ route('manager.comenzi.store') }}"
        class="form-grid" data-validate>
        @csrf

        <div class="field">
            <label for="Client">Client</label>
            <input id="Client" type="text" name="Client" value="{{ old('Client') }}"
                required maxlength="255">
        </div>

        <div class="form-row">
            <div class="field">
                <label for="Data_Inregistrare">Data inregistrarii</label>
                <input id="Data_Inregistrare" type="date" name="Data_Inregistrare"
                    data-date-start value="{{ old('Data_Inregistrare', now()->toDateString()) }}"
                    required>
            </div>
            <div class="field">
                <label for="Termen_Limita">Termen limita</label>
                <input id="Termen_Limita" type="date" name="Termen_Limita"
                    data-date-end value="{{ old('Termen_Limita', now()->addDays(3)->toDateString()) }}"
                    required>
            </div>
        </div>

        <div class="section-title">
            <h3>Linii produs</h3>
            <button type="button" class="btn btn-secondary btn-small" data-add-comanda>
                Adauga linie
            </button>
        </div>

        <div id="comenzi-linii" class="stack"></div>

        <div class="total-box">
            <span>Total comanda</span>
            <span id="comanda-total">0,00 lei</span>
        </div>

        <div class="form-actions">
            <button type="submit" class="btn btn-primary">Inregistreaza comanda</button>
        </div>
    </form>

    <template id="comanda-line-template">
        <div class="dynamic-row dynamic-row-wide" data-row data-comanda-line>
            <div class="field">
                <label>Produs</label>
                <select data-field="produs" data-name="produse[__INDEX__][ID_Produs]" required>
                    <option value="">Selecteaza produsul</option>
                    @foreach ($produse as $produs)
                        <option value="{{ $produs->ID_Produs }}"
                            data-price="{{ (float) $produs->Pret_Unitate }}">
                            {{ $produs->Nume }} ({{ $produs->Cod_Produs }}) -
                            {{ number_format((float) $produs->Pret_Unitate, 2, ',', '.') }} lei/buc
                        </option>
                    @endforeach
                </select>
                <span class="product-price" data-line-price></span>
            </div>
            <div class="field">
                <label>Cantitate</label>
                <input type="number" data-field="cantitate"
                    data-name="produse[__INDEX__][Cantitate_Comandata]"
                    min="1" step="1" required>
            </div>
            <div class="field">
                <label>Total linie</label>
                <span class="line-total" data-line-total>0,00 lei</span>
            </div>
            <button type="button" class="btn btn-danger btn-small" data-remove-row>
                Elimina
            </button>
        </div>
    </template>
@endif
