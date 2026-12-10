@if (session('success'))
    <div class="alert alert-success" role="status">
        {{ session('success') }}
    </div>
@endif

@if ($errors->any())
    <div class="alert alert-error" role="alert">
        <strong>Operatiunea nu a putut fi finalizata.</strong>
        <ul>
            @foreach ($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
@endif

@if (session('deficite'))
    <div class="alert alert-warning" role="alert">
        <strong>Stoc insuficient pentru lansarea in productie.</strong>
        <ul>
            @foreach (session('deficite') as $deficit)
                <li>
                    {{ $deficit['Nume'] }}: necesar
                    {{ number_format((float) $deficit['Cantitate_Necesara'], 4, ',', '.') }}
                    {{ $deficit['Unitate_Masura'] }}, disponibil
                    {{ number_format((float) $deficit['Cantitate_Disponibila'], 4, ',', '.') }}
                    {{ $deficit['Unitate_Masura'] }}
                </li>
            @endforeach
        </ul>
    </div>
@endif
