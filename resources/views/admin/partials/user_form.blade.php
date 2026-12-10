<div class="section-title">
    <h2>Utilizator nou</h2>
</div>

<form method="POST" action="{{ route('admin.utilizatori.store') }}" class="form-grid" data-validate>
    @csrf

    <div class="field">
        <label for="Nume">Nume</label>
        <input id="Nume" type="text" name="Nume" value="{{ old('Nume') }}" required maxlength="150">
    </div>

    <div class="field">
        <label for="Email">Email</label>
        <input id="Email" type="email" name="Email" value="{{ old('Email') }}" required maxlength="191">
    </div>

    <div class="field">
        <label for="ID_Rol">Rol</label>
        <select id="ID_Rol" name="ID_Rol" required>
            @foreach ($roluri as $rol)
                <option value="{{ $rol->ID_Rol }}" @selected(old('ID_Rol') == $rol->ID_Rol)>
                    {{ $rol->Nume }}
                </option>
            @endforeach
        </select>
    </div>

    <div class="form-row">
        <div class="field">
            <label for="Parola">Parola</label>
            <input id="Parola" type="password" name="Parola" required minlength="8">
        </div>
        <div class="field">
            <label for="Parola_confirmation">Confirmare parola</label>
            <input id="Parola_confirmation" type="password" name="Parola_confirmation"
                required minlength="8">
        </div>
    </div>

    <label class="checkbox-row">
        <input type="checkbox" name="Activ" value="1" checked>
        Cont activ
    </label>

    <div class="form-actions">
        <button type="submit" class="btn btn-primary">Creeaza utilizator</button>
    </div>
</form>
