# 02 — Eloquent Models, Role-Based Table Security & Auth Layer

> **Prerequisite:** Complete `01_LARAVEL_REBUILD_AND_DB_CONFIG.md`. Follow all coding norms (`PascalCase` classes, `<= 20` lines/method, `<= 250` lines/class).

## 1. Custom Security Controls (Beyond Default Laravel)

In addition to Laravel's built-in CSRF protection, encrypted sessions, bcrypt hashing, and parameterized Eloquent queries, implement **defense-in-depth** across three layers:

1. **Model-Level Role Permission Guard (`app/Models/Concerns/HasRoleTablePermissions.php`):**
    - Create a reusable Trait `HasRoleTablePermissions` used by domain Eloquent models and hooked into Eloquent model lifecycle events (`creating`, `updating`, `deleting`) as well as explicit query permission checks.
    - Maintain a centralized permission matrix (`config/role_permissions.php`) mapping each table name (`roluri`, `utilizatori`, `comenzi`, `produse`, `materiale`, `detalii_comanda`, `retetar`, `pasi_prelucrare`, `productie`, `executii_operatii`, `intrari_materiale`, `consum_materiale`, `receptie`, `stoc`, `gestionare_iesiri`, `alerte_materiale`) to the allowed `ID_Rol` / role names for `create`, `read`, `update`, and `delete`.
    - When an authenticated session is active and a model mutation violates the current user's `ID_Rol` rules for that table, throw a custom `App\Exceptions\UnauthorizedTableActionException` (HTTP `403`). (Bypass check only when running console seeders/tests without an active HTTP guard, unless explicitly acting as a user).
2. **HTTP Route RBAC Middleware (`app/Http/Middleware/EnsureUserHasRole.php`):**
    - Protect route groups by role name (`Administrator`, `Inginer_Productie`, `Manager_Comenzi`, `Operator_Productie`).
    - Verify both `Auth::check()` and `$user->Activ === 1` on every request; immediately log out and invalidate the session if an admin deactivated the account mid-session.
3. **Authentication Hardening (`app/Http/Controllers/AuthController.php` & `LoginRequest.php`):**
    - Authenticate via `utilizatori.Email` + `utilizatori.Parola_Hash` (`Hash::check()`), while displaying `utilizatori.Nume` as the user's display name in the UI.
    - Apply Laravel `RateLimiter` (max 5 failed attempts per minute per `Email` + IP) to mitigate brute-force attacks.
    - Call `$request->session()->regenerate()` on login and `$request->session()->invalidate()` + `regenerateToken()` on logout.
    - Never reveal whether the email or password was wrong (always return generic message: _"Date de autentificare invalide sau cont inactiv."_).
    - Hide `Parola_Hash` on `Utilizator` (`protected $hidden = ['Parola_Hash'];`). --- ## 2. The 4 System Roles (`roluri`) All authorization checks map to these exact 4 roles: 1. **`Administrator`** (`/admin`) — Manages `utilizatori` and `roluri` (create users, assign roles, activate/deactivate accounts). 2. **`Inginer_Productie`** (`/inginer`) — Manages `produse` (including `Pret_Unitate`), `retetar` (BOM), `pasi_prelucrare` (routing steps), and `materiale` catalog definitions. 3. **`Manager_Comenzi`** (`/manager`) — Manages `comenzi` and `detalii_comanda`, launches orders into production (`productie`), views `alerte_materiale`, and executes deliveries (`gestionare_iesiri`). 4. **`Operator_Productie`** (`/operator`) — Views active `productie` runs, logs step executions (`executii_operatii`) with lot-specific material consumption (`consum_materiale` + `intrari_materiale`), and records finished goods reception (`receptie`). --- ## 3. Eloquent Model Specifications (`app/Models/`) Every model must define `public $timestamps = false;`, explicit `$table`, explicit `$primaryKey`, `$fillable`, `$casts`, and `use HasRoleTablePermissions;`. Keep every model file concise (`<= 120` lines) with methods `<= 20` lines:

4. **`Rol` (`roluri`, PK `ID_Rol`):** `Nume`, `Descriere`; `hasMany(Utilizator)`.
5. **`Utilizator` (`utilizatori`, PK `ID_Utilizator`):** Extends `Illuminate\Foundation\Auth\User`; `ID_Rol`, `Nume`, `Email`, `Parola_Hash`, `Activ`, `Data_Creare`. Override `getAuthPassword()` to return `Parola_Hash`. `belongsTo(Rol)`.
6. **`Comanda` (`comenzi`, PK `ID_Comanda`):** `ID_Manager`, `Client`, `Data_Inregistrare`, `Termen_Limita`, `Stare`. Relationships: `manager()` (`belongsTo` `Utilizator`), `produse()` (`belongsToMany` `Produs` via `detalii_comanda` with pivot `Cantitate_Comandata`, `Pret_Unitate`), `productii()` (`hasMany` `Productie`), `iesiri()` (`hasMany` `GestionareIesire`). Helper `calculeazaPretTotal()` summing `Cantitate_Comandata * Pret_Unitate`.
7. **`Produs` (`produse`, PK `ID_Produs`):** `ID_Inginer`, `Cod_Produs`, `Nume`, `Pret_Unitate`, `Activ`. Relationships: `inginer()`, `materiale()` (`belongsToMany` `Material` via `retetar` with pivot `Cantitate_Standard`), `pasiPrelucrare()` (`hasMany` `PasPrelucrare` ordered by `Ordine_Executie`), `stoc()` (`hasOne` `Stoc`).
8. **`Material` (`materiale`, PK `ID_Material`):** `Cod_Material`, `Nume`, `Unitate_Masura`, `Prag_Minim`, `Activ`. Relationships: `intrari()` (`hasMany` `IntrareMaterial`), `alerte()` (`hasMany` `AlertaMaterial`). Helper `stocDisponibil()` computing `SUM(intrari.Cantitate) - SUM(consumuri.Cantitate_Consumata)`.
9. **`PasPrelucrare` (`pasi_prelucrare`, PK `ID_Pas`):** `ID_Produs`, `Ordine_Executie`, `Nume_Proces`, `Timp_Standard`, `Pret_Ora_Standard`, `Masina`. `belongsTo(Produs)`.
10. **`Productie` (`productie`, PK `ID_Productie`):** `ID_Comanda`, `ID_Produs`, `ID_Pas_Curent`, `Cantitate_Planificata`, `Stare`, `Data_Inceput`, `Data_Finalizare`. Relationships: `comanda()`, `produs()`, `pasCurent()`, `executii()`, `receptii()`.
11. **`ExecutieOperatie` (`executii_operatii`, PK `ID_Executie`):** `ID_Productie`, `ID_Produs`, `ID_Pas`, `ID_Operator`, `Data_Raportare`, `Timp_Prelucrare`, `Tarif_Orar_Aplicat`, `Cantitate_Buna`, `Rebuturi`, `Observatii`. Relationships: `productie()`, `pas()`, `operator()`, `consumuri()`.
12. **`IntrareMaterial` (`intrari_materiale`, PK `ID_Intrare`):** `ID_Material`, `ID_Utilizator`, `Data_Intrare`, `Furnizor`, `Document_Intrare`, `Cantitate`, `Cost_Unitar`. Relationships: `material()`, `utilizator()`, `consumuri()`. Helper `cantitateRamasaLot()` (`Cantitate - SUM(consumuri.Cantitate_Consumata)`).
13. **`ConsumMaterial` (`consum_materiale`, PK `ID_Consum`):** `ID_Executie`, `ID_Intrare`, `Cantitate_Consumata`, `Cantitate_Rebut`. Relationships: `executie()`, `intrare()`.
14. **`Receptie` (`receptie`, PK `ID_Receptie`):** `ID_Productie`, `ID_Comanda`, `ID_Utilizator`, `Data_Receptie`, `Cantitate` (no `ID_Produs` column per `alter_schema.sql`). Relationships: `productie()`, `comanda()`, `utilizator()`.
15. **`Stoc` (`stoc`, PK `ID_Produs`, `$incrementing = false`):** `ID_Produs`, `Cantitate`. `belongsTo(Produs)`.
16. **`GestionareIesire` (`gestionare_iesiri`, PK `ID_Iesire`):** `ID_Comanda`, `ID_Produs`, `ID_Utilizator`, `Data_Iesire`, `Cantitate`, `Document_Iesire`. Relationships: `comanda()`, `produs()`, `utilizator()`.
17. **`AlertaMaterial` (`alerte_materiale`, PK `ID_Alerta`):** `ID_Material`, `ID_Comanda`, `Data_Generare`, `Cantitate_Necesara`, `Cantitate_Disponibila`, `Stare`, `Mesaj`, `Data_Rezolvare`, `ID_Utilizator_Rezolvare`. Relationships: `material()`, `comanda()`, `utilizatorRezolvare()`.

> **Composite Pivot Rule:** `detalii_comanda` (`ID_Comanda`, `ID_Produs`) and `retetar` (`ID_Produs`, `ID_Material`) use composite primary keys. Modify them exclusively via Eloquent `belongsToMany` methods (`attach`, `sync`, `updateExistingPivot`, `detach`) or `DB::table(...)` with both keys in `where()`.

---

## 4. Form Request Validators (`app/Http/Requests/`)

Create dedicated `FormRequest` classes (each `<= 60` lines) so controllers never contain inline validation arrays:

- `LoginRequest`, `StoreUtilizatorRequest`, `UpdateUtilizatorRequest`
- `StoreProdusRequest`, `StoreMaterialRequest`, `StoreIntrareMaterialRequest`
- `StoreComandaRequest`, `StoreLivrareRequest`
- `StoreExecutieOperatieRequest`, `StoreReceptieRequest`

---

## 5. Phase 2 Verification

- Run `php -l` on all files in `app/Models/`, `app/Http/Middleware/`, and `app/Http/Requests/`.
- Confirm every method across all created classes is `<= 20` lines.
