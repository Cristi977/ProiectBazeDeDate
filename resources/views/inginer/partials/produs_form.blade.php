<div class="section-title">
    <h2>Produs si retetar</h2>
</div>

<form id="produs-form" method="POST" action="{{ route('inginer.produse.store') }}"
    data-store-action="{{ route('inginer.produse.store') }}" class="form-grid" data-validate>
    @csrf
    <input id="produs-method" type="hidden" name="_method" value="PUT" disabled>
    <input id="produs-id" type="hidden" name="ID_Produs" value="">

    <div class="field">
        <label for="produs-cod">Cod produs</label>
        <input id="produs-cod" type="text" name="Cod_Produs" value="{{ old('Cod_Produs') }}"
            required maxlength="50">
    </div>

    <div class="field">
        <label for="produs-nume">Nume produs</label>
        <input id="produs-nume" type="text" name="Nume" value="{{ old('Nume') }}"
            required maxlength="255">
    </div>

    <div class="form-row">
        <div class="field">
            <label for="produs-pret">Pret unitar</label>
            <input id="produs-pret" type="number" name="Pret_Unitate"
                value="{{ old('Pret_Unitate') }}" step="0.0001" min="0" required>
        </div>
        <label class="checkbox-row">
            <input id="produs-activ" type="checkbox" name="Activ" value="1" checked>
            Produs activ
        </label>
    </div>

    <div class="section-title">
        <h3>Retetar (BOM)</h3>
        <button type="button" class="btn btn-secondary btn-small" data-add-retetar>
            Adauga material
        </button>
    </div>
    <div id="retetar-rows" class="stack"></div>

    <div class="section-title">
        <h3>Pasi de prelucrare</h3>
        <button type="button" class="btn btn-secondary btn-small" data-add-pas>
            Adauga pas
        </button>
    </div>
    <div id="pasi-rows" class="stack"></div>

    <div class="form-actions">
        <button type="submit" class="btn btn-primary">Salveaza produsul</button>
        <button type="button" class="btn btn-secondary" data-reset-produs>
            Formular nou
        </button>
    </div>
</form>

<template id="retetar-template">
    <div class="dynamic-row" data-row>
        <div class="field">
            <label>Material</label>
            <select data-field="material" data-name="retetar[__INDEX__][ID_Material]" required>
                <option value="">Selecteaza materialul</option>
                @foreach ($materiale as $material)
                    <option value="{{ $material->ID_Material }}">
                        {{ $material->Nume }} ({{ $material->Unitate_Masura }})
                    </option>
                @endforeach
            </select>
        </div>
        <div class="field">
            <label>Cantitate standard</label>
            <input type="number" data-field="cantitate"
                data-name="retetar[__INDEX__][Cantitate_Standard]"
                step="0.0001" min="0.0001" required>
        </div>
        <button type="button" class="btn btn-danger btn-small" data-remove-row>
            Elimina
        </button>
    </div>
</template>

<template id="pas-template">
    <div class="dynamic-row step-row" data-row>
        <div class="field">
            <label>Ordine</label>
            <span class="status-pill status-planificata" data-step-number>1</span>
        </div>
        <div class="field">
            <label>Nume proces</label>
            <input type="text" data-field="nume" data-name="pasi[__INDEX__][Nume_Proces]"
                required maxlength="255">
        </div>
        <div class="field">
            <label>Timp standard</label>
            <input type="number" data-field="timp" data-name="pasi[__INDEX__][Timp_Standard]"
                step="0.0001" min="0" required>
        </div>
        <div class="field">
            <label>Tarif ora</label>
            <input type="number" data-field="pret"
                data-name="pasi[__INDEX__][Pret_Ora_Standard]"
                step="0.0001" min="0" required>
        </div>
        <div class="field">
            <label>Masina</label>
            <input type="text" data-field="masina" data-name="pasi[__INDEX__][Masina]"
                maxlength="100">
        </div>
        <button type="button" class="btn btn-danger btn-small" data-remove-row>
            Elimina
        </button>
    </div>
</template>
