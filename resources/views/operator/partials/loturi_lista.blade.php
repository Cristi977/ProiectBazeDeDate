<div class="section-title">
    <h2>Loturi in lucru</h2>
    <span class="muted">{{ $loturiInLucru->count() }} loturi</span>
</div>

<div class="table-wrap">
    <table>
        <thead>
            <tr>
                <th>Lot</th>
                <th>Comanda</th>
                <th>Produs</th>
                <th class="numeric">Cantitate</th>
                <th>Pas curent</th>
                <th>Data inceput</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($loturiInLucru as $lot)
                <tr>
                    <td>#{{ $lot->ID_Productie }}</td>
                    <td>#{{ $lot->ID_Comanda }}</td>
                    <td>{{ $lot->produs?->Nume ?? '-' }}</td>
                    <td class="numeric">{{ $lot->Cantitate_Planificata }}</td>
                    <td>
                        @if ($lot->pasCurent)
                            <div>{{ $lot->pasCurent->Nume_Proces }}</div>
                            <span class="muted">
                                Ordine {{ $lot->pasCurent->Ordine_Executie }}
                                - {{ $lot->pasCurent->Masina ?? 'fara masina' }}
                            </span>
                        @else
                            <span class="muted">-</span>
                        @endif
                    </td>
                    <td>{{ $lot->Data_Inceput?->format('d.m.Y H:i') ?? '-' }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="6" class="empty-state">Nu exista loturi in lucru.</td>
                </tr>
            @endforelse
        </tbody>
    </table>
</div>

<hr class="section-divider">

<div class="section-title">
    <h2>Loturi finalizate</h2>
    <span class="muted">{{ $loturiFinalizate->count() }} loturi</span>
</div>

<div class="table-wrap">
    <table>
        <thead>
            <tr>
                <th>Lot</th>
                <th>Comanda</th>
                <th>Produs</th>
                <th class="numeric">Planificat</th>
                <th class="numeric">Receptionat</th>
                <th>Data finalizare</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($loturiFinalizate as $lot)
                <tr>
                    <td>#{{ $lot->ID_Productie }}</td>
                    <td>#{{ $lot->ID_Comanda }}</td>
                    <td>{{ $lot->produs?->Nume ?? '-' }}</td>
                    <td class="numeric">{{ $lot->Cantitate_Planificata }}</td>
                    <td class="numeric">{{ (int) $lot->receptii->sum('Cantitate') }}</td>
                    <td>{{ $lot->Data_Finalizare?->format('d.m.Y H:i') ?? '-' }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="6" class="empty-state">Nu exista loturi finalizate.</td>
                </tr>
            @endforelse
        </tbody>
    </table>
</div>
