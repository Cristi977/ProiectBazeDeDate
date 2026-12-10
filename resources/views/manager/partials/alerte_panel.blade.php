<div class="section-title">
    <h2>Alerte materiale active</h2>
    <span class="muted">{{ $alerte->count() }} alerte</span>
</div>

@forelse ($alerte as $alerta)
    <div class="alert alert-warning">
        <div class="section-title">
            <h3>{{ $alerta->material?->Nume ?? 'Material' }}</h3>
            <span class="muted">
                Comanda #{{ $alerta->ID_Comanda }}
                - {{ $alerta->Data_Generare?->format('d.m.Y H:i') }}
            </span>
        </div>
        <p>{{ $alerta->Mesaj }}</p>
        <div class="row-actions">
            <span class="muted">
                Necesar {{ number_format((float) $alerta->Cantitate_Necesara, 4, ',', '.') }}
                {{ $alerta->material?->Unitate_Masura }}
                | Disponibil
                {{ number_format((float) $alerta->Cantitate_Disponibila, 4, ',', '.') }}
                {{ $alerta->material?->Unitate_Masura }}
            </span>
            <form method="POST" action="{{ route('manager.alerte.rezolva', $alerta) }}">
                @csrf
                <button type="submit" class="btn btn-success btn-small">
                    Marcheaza rezolvata
                </button>
            </form>
        </div>
    </div>
@empty
    <div class="empty-state">Nu exista alerte de materiale active.</div>
@endforelse
