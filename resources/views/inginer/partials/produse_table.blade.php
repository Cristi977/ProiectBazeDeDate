<div class="section-title">
    <h2>Produse existente</h2>
    <span class="muted">{{ $produse->count() }} produse</span>
</div>

<div class="table-wrap">
    <table>
        <thead>
            <tr>
                <th>Cod</th>
                <th>Produs</th>
                <th class="numeric">Pret</th>
                <th class="numeric">Stoc</th>
                <th>Retetar / pasi</th>
                <th>Actiuni</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($produse as $produs)
                @php
                    $produsData = [
                        'id' => $produs->ID_Produs,
                        'cod' => $produs->Cod_Produs,
                        'nume' => $produs->Nume,
                        'pret' => $produs->Pret_Unitate,
                        'activ' => (bool) $produs->Activ,
                        'retetar' => $produs->materiale->map(fn ($material) => [
                            'ID_Material' => $material->ID_Material,
                            'Cantitate_Standard' => $material->pivot->Cantitate_Standard,
                        ])->values(),
                        'pasi' => $produs->pasiPrelucrare->map(fn ($pas) => [
                            'Nume_Proces' => $pas->Nume_Proces,
                            'Timp_Standard' => $pas->Timp_Standard,
                            'Pret_Ora_Standard' => $pas->Pret_Ora_Standard,
                            'Masina' => $pas->Masina,
                        ])->values(),
                    ];
                @endphp
                <tr>
                    <td>{{ $produs->Cod_Produs }}</td>
                    <td>
                        {{ $produs->Nume }}
                        <span class="status-pill status-{{ $produs->Activ ? 'activa' : 'anulata' }}">
                            {{ $produs->Activ ? 'Activ' : 'Inactiv' }}
                        </span>
                    </td>
                    <td class="numeric">
                        {{ number_format((float) $produs->Pret_Unitate, 2, ',', '.') }}
                    </td>
                    <td class="numeric">{{ (int) ($produs->stoc?->Cantitate ?? 0) }}</td>
                    <td>
                        <div>{{ $produs->materiale->count() }} materiale</div>
                        <div>{{ $produs->pasiPrelucrare->count() }} pasi</div>
                    </td>
                    <td>
                        <button type="button" class="btn btn-secondary btn-small"
                            data-edit-produs
                            data-produs="{{ json_encode($produsData) }}"
                            data-action="{{ route('inginer.produse.update', $produs) }}">
                            Editeaza
                        </button>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="6" class="empty-state">Nu exista produse in catalog.</td>
                </tr>
            @endforelse
        </tbody>
    </table>
</div>
