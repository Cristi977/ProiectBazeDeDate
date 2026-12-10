<div class="section-title">
    <h2>Utilizatori existenti</h2>
    <span class="muted">{{ $utilizatori->count() }} conturi</span>
</div>

<div class="table-wrap">
    <table>
        <thead>
            <tr>
                <th>Nume</th>
                <th>Email</th>
                <th>Rol</th>
                <th>Stare</th>
                <th>Actiuni</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($utilizatori as $utilizator)
                <tr>
                    <td>{{ $utilizator->Nume }}</td>
                    <td>{{ $utilizator->Email }}</td>
                    <td>{{ $utilizator->rol?->Nume ?? '-' }}</td>
                    <td>
                        <span class="status-pill status-{{ $utilizator->Activ ? 'activa' : 'anulata' }}">
                            {{ $utilizator->Activ ? 'Activ' : 'Inactiv' }}
                        </span>
                    </td>
                    <td>
                        <div class="row-actions">
                            <form method="POST"
                                action="{{ route('admin.utilizatori.toggle', $utilizator) }}">
                                @csrf
                                <button type="submit" class="btn btn-secondary btn-small">
                                    {{ $utilizator->Activ ? 'Dezactiveaza' : 'Activeaza' }}
                                </button>
                            </form>
                        </div>

                        <details>
                            <summary>Editeaza</summary>
                            <form method="POST"
                                action="{{ route('admin.utilizatori.update', $utilizator) }}"
                                class="form-grid" data-validate>
                                @csrf
                                @method('PUT')
                                <div class="field">
                                    <label for="Nume-{{ $utilizator->ID_Utilizator }}">Nume</label>
                                    <input id="Nume-{{ $utilizator->ID_Utilizator }}" type="text"
                                        name="Nume" value="{{ old('Nume', $utilizator->Nume) }}"
                                        required maxlength="150">
                                </div>
                                <div class="field">
                                    <label for="Email-{{ $utilizator->ID_Utilizator }}">Email</label>
                                    <input id="Email-{{ $utilizator->ID_Utilizator }}" type="email"
                                        name="Email" value="{{ old('Email', $utilizator->Email) }}"
                                        required maxlength="191">
                                </div>
                                <div class="field">
                                    <label for="Rol-{{ $utilizator->ID_Utilizator }}">Rol</label>
                                    <select id="Rol-{{ $utilizator->ID_Utilizator }}" name="ID_Rol"
                                        required>
                                        @foreach ($roluri as $rol)
                                            <option value="{{ $rol->ID_Rol }}"
                                                @selected((int) $utilizator->ID_Rol === (int) $rol->ID_Rol)>
                                                {{ $rol->Nume }}
                                            </option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="form-row">
                                    <div class="field">
                                        <label for="Parola-{{ $utilizator->ID_Utilizator }}">
                                            Parola noua
                                        </label>
                                        <input id="Parola-{{ $utilizator->ID_Utilizator }}"
                                            type="password" name="Parola" minlength="8"
                                            placeholder="Optional">
                                    </div>
                                    <div class="field">
                                        <label for="Confirmare-{{ $utilizator->ID_Utilizator }}">
                                            Confirmare
                                        </label>
                                        <input id="Confirmare-{{ $utilizator->ID_Utilizator }}"
                                            type="password" name="Parola_confirmation" minlength="8"
                                            placeholder="Optional">
                                    </div>
                                </div>
                                <div class="form-actions">
                                    <button type="submit" class="btn btn-primary btn-small">
                                        Salveaza modificarile
                                    </button>
                                </div>
                            </form>
                        </details>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="5" class="empty-state">Nu exista utilizatori.</td>
                </tr>
            @endforelse
        </tbody>
    </table>
</div>
