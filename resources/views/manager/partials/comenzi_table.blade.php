<div class="section-title">
    <h2>Comenzi inregistrate</h2>
    <span class="muted">{{ $comenzi->count() }} comenzi</span>
</div>

<div class="table-wrap">
    <table>
        <thead>
            <tr>
                <th>Comanda</th>
                <th>Client</th>
                <th>Manager</th>
                <th>Termen</th>
                <th>Produse</th>
                <th class="numeric">Total</th>
                <th>Stare</th>
                <th>Loturi</th>
                <th>Actiuni</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($comenzi as $comanda)
                <tr>
                    <td>
                        #{{ $comanda->ID_Comanda }}
                        <div class="muted">{{ $comanda->Data_Inregistrare?->format('d.m.Y') }}</div>
                    </td>
                    <td>{{ $comanda->Client }}</td>
                    <td>{{ $comanda->manager?->Nume ?? '-' }}</td>
                    <td>{{ $comanda->Termen_Limita?->format('d.m.Y') ?? '-' }}</td>
                    <td>
                        @foreach ($comanda->produse as $produs)
                            <div>
                                {{ $produs->pivot->Cantitate_Comandata }} x {{ $produs->Nume }}
                            </div>
                        @endforeach
                    </td>
                    <td class="numeric">
                        {{ number_format($comanda->calculeazaPretTotal(), 2, ',', '.') }} lei
                    </td>
                    <td>
                        <span class="status-pill status-{{ strtolower($comanda->Stare) }}">
                            {{ $comanda->Stare }}
                        </span>
                    </td>
                    <td>
                        @forelse ($comanda->productii as $lot)
                            <div>
                                Lot #{{ $lot->ID_Productie }}
                                <span class="status-pill status-{{ strtolower($lot->Stare) }}">
                                    {{ $lot->Stare }}
                                </span>
                            </div>
                        @empty
                            <span class="muted">-</span>
                        @endforelse
                    </td>
                    <td>
                        <div class="row-actions">
                            @if ($comanda->Stare === 'Asteptare')
                                <form method="POST"
                                    action="{{ route('manager.comenzi.lanseaza', $comanda) }}">
                                    @csrf
                                    <button type="submit" class="btn btn-primary btn-small">
                                        Pune in productie
                                    </button>
                                </form>
                                <form method="POST"
                                    action="{{ route('manager.comenzi.anuleaza', $comanda) }}"
                                    data-confirm="Anulati comanda #{{ $comanda->ID_Comanda }}?">
                                    @csrf
                                    <button type="submit" class="btn btn-danger btn-small">
                                        Anuleaza
                                    </button>
                                </form>
                            @elseif ($comanda->Stare === 'Finalizata')
                                <form method="POST"
                                    action="{{ route('manager.comenzi.livreaza', $comanda) }}"
                                    class="inline-form">
                                    @csrf
                                    <input type="text" name="Document_Iesire"
                                        placeholder="Document iesire" maxlength="100">
                                    <button type="submit" class="btn btn-success btn-small">
                                        Livreaza
                                    </button>
                                </form>
                            @elseif ($comanda->Stare === 'Productie')
                                <span class="muted">In productie</span>
                            @else
                                <span class="muted">-</span>
                            @endif
                        </div>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="9" class="empty-state">Nu exista comenzi inregistrate.</td>
                </tr>
            @endforelse
        </tbody>
    </table>
</div>
