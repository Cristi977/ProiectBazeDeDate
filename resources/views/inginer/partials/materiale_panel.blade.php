<div class="stack">
    <div class="grid-2">
        <div class="card">
            <div class="section-title">
                <h2>Material nou</h2>
            </div>
            <form method="POST" action="{{ route('inginer.materiale.store') }}"
                class="form-grid" data-validate>
                @csrf
                <div class="field">
                    <label for="Cod_Material">Cod material</label>
                    <input id="Cod_Material" type="text" name="Cod_Material"
                        value="{{ old('Cod_Material') }}" required maxlength="50">
                </div>
                <div class="field">
                    <label for="Material_Nume">Nume</label>
                    <input id="Material_Nume" type="text" name="Nume"
                        value="{{ old('Nume') }}" required maxlength="255">
                </div>
                <div class="form-row">
                    <div class="field">
                        <label for="Unitate_Masura">Unitate de masura</label>
                        <input id="Unitate_Masura" type="text" name="Unitate_Masura"
                            value="{{ old('Unitate_Masura') }}" required maxlength="20">
                    </div>
                    <div class="field">
                        <label for="Prag_Minim">Prag minim</label>
                        <input id="Prag_Minim" type="number" name="Prag_Minim"
                            value="{{ old('Prag_Minim', 0) }}" step="0.0001" min="0" required>
                    </div>
                </div>
                <label class="checkbox-row">
                    <input type="checkbox" name="Activ" value="1" checked>
                    Material activ
                </label>
                <div class="form-actions">
                    <button type="submit" class="btn btn-primary">Salveaza materialul</button>
                </div>
            </form>
        </div>

        <div class="card">
            <div class="section-title">
                <h2>Intrare lot material</h2>
            </div>
            <form method="POST" action="{{ route('inginer.intrari.store') }}"
                class="form-grid" data-validate>
                @csrf
                <div class="field">
                    <label for="ID_Material">Material</label>
                    <select id="ID_Material" name="ID_Material" required>
                        <option value="">Selecteaza materialul</option>
                        @foreach ($materiale as $material)
                            <option value="{{ $material->ID_Material }}">
                                {{ $material->Nume }} ({{ $material->Unitate_Masura }})
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="field">
                    <label for="Data_Intrare">Data intrarii</label>
                    <input id="Data_Intrare" type="datetime-local" name="Data_Intrare"
                        value="{{ old('Data_Intrare', now()->format('Y-m-d\TH:i')) }}" required>
                </div>
                <div class="form-row">
                    <div class="field">
                        <label for="Furnizor">Furnizor</label>
                        <input id="Furnizor" type="text" name="Furnizor"
                            value="{{ old('Furnizor') }}" maxlength="255">
                    </div>
                    <div class="field">
                        <label for="Document_Intrare">Document</label>
                        <input id="Document_Intrare" type="text" name="Document_Intrare"
                            value="{{ old('Document_Intrare') }}" maxlength="100">
                    </div>
                </div>
                <div class="form-row">
                    <div class="field">
                        <label for="Cantitate">Cantitate</label>
                        <input id="Cantitate" type="number" name="Cantitate"
                            value="{{ old('Cantitate') }}" step="0.0001" min="0.0001" required>
                    </div>
                    <div class="field">
                        <label for="Cost_Unitar">Cost unitar</label>
                        <input id="Cost_Unitar" type="number" name="Cost_Unitar"
                            value="{{ old('Cost_Unitar') }}" step="0.0001" min="0" required>
                    </div>
                </div>
                <div class="form-actions">
                    <button type="submit" class="btn btn-primary">Inregistreaza intrarea</button>
                </div>
            </form>
        </div>
    </div>

    <div class="card">
        <div class="section-title">
            <h2>Stoc materiale</h2>
        </div>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Cod</th>
                        <th>Material</th>
                        <th>UM</th>
                        <th class="numeric">Prag minim</th>
                        <th class="numeric">Stoc disponibil</th>
                        <th>Stare</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($materiale as $material)
                        @php($stoc = $material->stocDisponibil())
                        <tr>
                            <td>{{ $material->Cod_Material }}</td>
                            <td>{{ $material->Nume }}</td>
                            <td>{{ $material->Unitate_Masura }}</td>
                            <td class="numeric">
                                {{ number_format((float) $material->Prag_Minim, 4, ',', '.') }}
                            </td>
                            <td class="numeric">
                                {{ number_format($stoc, 4, ',', '.') }}
                            </td>
                            <td>
                                <span class="status-pill status-{{ $stoc < (float) $material->Prag_Minim ? 'activa' : 'finalizata' }}">
                                    {{ $stoc < (float) $material->Prag_Minim ? 'Sub prag' : 'OK' }}
                                </span>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="empty-state">Nu exista materiale.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
