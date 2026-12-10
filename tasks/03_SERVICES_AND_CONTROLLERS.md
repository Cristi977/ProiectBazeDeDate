# 03 — Domain Services, Transactional Workflows & Thin Controllers

> **Prerequisite:** Complete `02_MODELS_AND_SECURITY_LAYER.md`. Strictly enforce: **every method `<= 20` lines**, **every class `<= 250` lines**. Split complex workflows into focused helper methods or sub-services.

## 1. Domain Services (`app/Services/`)

All business logic and `DB::transaction()` boundaries live in `app/Services/`.

1. **`UtilizatorService.php` (Administrator logic):**
    - `creeazaUtilizator(array $date): Utilizator` — Hashes password via `Hash::make()`, saves user with `Activ = 1`.
    - `actualizeazaUtilizator(Utilizator $user, array $date): Utilizator` — Updates `Nume`, `Email`, `ID_Rol`, `Activ`, and re-hashes password only if provided.
    - `comutaStareActiv(Utilizator $user, int $adminId): Utilizator` — Prevents an admin from deactivating their own active account, toggles `Activ`.

2. **`CatalogTehnologicService.php` (Inginer de producție logic):**
    - `salveazaProdusComplet(array $dateProdus, array $retetarItems, array $pasiItems, int $inginerId): Produs` — Inside `DB::transaction`:
        1. Creates or updates `Produs` (`Cod_Produs`, `Nume`, `Pret_Unitate`, `ID_Inginer`, `Activ`).
        2. Syncs `retetar` pivot rows (`ID_Material` $\rightarrow$ `Cantitate_Standard`), rejecting empty BOMs.
        3. Replaces/updates `pasi_prelucrare` rows (`Ordine_Executie`, `Nume_Proces`, `Timp_Standard`, `Pret_Ora_Standard`, `Masina`), enforcing unique sequential `Ordine_Executie` starting at `1`.
    - `inregistreazaMaterial(array $date): Material` — Creates/updates `materiale` master records.
    - `inregistreazaIntrareMaterial(array $date, int $userId): IntrareMaterial` — Records incoming material lot in `intrari_materiale`.

3. **`ComandaService.php` (Manager de comenzi — Order & Launch logic):**
    - `creeazaComanda(array $dateComanda, array $liniiProduse, int $managerId): Comanda` — Inside `DB::transaction`:
        1. Creates `Comanda` with `Stare = 'Asteptare'`, `Data_Inregistrare = today()`.
        2. For each selected product line, fetches current `Produs::findOrFail($idProdus)->Pret_Unitate` and attaches to `detalii_comanda` (`Cantitate_Comandata`, `Pret_Unitate`).
        3. Calculates and returns the summed order price $\sum (\text{Cantitate\_Comandata} \times \text{Pret\_Unitate})$.
    - `lanseazaInProductie(Comanda $comanda): array` — Inside `DB::transaction`:
        1. Verifies `Comanda->Stare === 'Asteptare'` and every ordered product has a valid `retetar` and at least one step in `pasi_prelucrare`.
        2. Aggregates total required quantity per `ID_Material` across all order lines (`Cantitate_Comandata * Cantitate_Standard`) and compares against available lot stock (`SUM(intrari) - SUM(consumuri)`).
        3. **If any material is insufficient:** Creates active alert rows in `alerte_materiale` (`Stare = 'Activa'`, `ID_Comanda`, `Cantitate_Necesara`, `Cantitate_Disponibila`, descriptive `Mesaj`), keeps `Comanda->Stare = 'Asteptare'`, and returns deficit details.
        4. **If all materials are available:** Creates one `Productie` lot per order line (`Stare = 'In_lucru'`, `ID_Pas_Curent` = first step by `Ordine_Executie`, `Data_Inceput = now()`), updates `Comanda->Stare = 'Productie'`, and returns created lots.
    - `anuleazaComanda(Comanda $comanda): Comanda` — Allowed only when `Stare === 'Asteptare'`; sets `Stare = 'Anulata'`.
    - `rezolvaAlerta(AlertaMaterial $alerta, int $userId): AlertaMaterial` — Marks alert `'Rezolvata'` with `Data_Rezolvare = now()` and `ID_Utilizator_Rezolvare`.

4. **`LivrareService.php` (Manager de comenzi — Delivery & Stock Check logic):**
    - `livreazaComanda(Comanda $comanda, int $managerId, ?string $documentIesire = null): void` — Inside `DB::transaction`:
        1. Validates `Comanda->Stare === 'Finalizata'`.
        2. Iterates through every line in `detalii_comanda` for `$comanda`: calculates remaining undelivered quantity (`Cantitate_Comandata - SUM(gestionare_iesiri.Cantitate)`), and checks `Stoc` (`stoc.Cantitate >= remainingQty`) with row lock (`lockForUpdate()`).
        3. **If any product lacks sufficient stock in `stoc`:** Throws `App\Exceptions\StocInsuficientException` (rolling back the transaction and returning a clear error to the Manager).
        4. **If `stoc` satisfies `detalii_comanda`:** Inserts a record into `gestionare_iesiri` (`ID_Comanda`, `ID_Produs`, `ID_Utilizator`, `Cantitate`, `Document_Iesire`), decrements `stoc.Cantitate`, and updates `Comanda->Stare = 'Livrata'`.

5. **`ExecutieProductieService.php` (Operator producție — Step Execution & Lot Consumption):**
    - `raporteazaPasCurent(Productie $lot, array $dateExecutie, array $consumuriLoturi, int $operatorId): ExecutieOperatie` — Inside `DB::transaction`:
        1. Validates `$lot->Stare === 'In_lucru'` and `$lot->ID_Pas_Curent !== null`.
        2. For each item in `$consumuriLoturi` (`ID_Intrare`, `Cantitate_Consumata`, `Cantitate_Rebut`): locks the `IntrareMaterial` row, verifies remaining lot balance (`Cantitate - alreadyConsumed >= Cantitate_Consumata`), and verifies the lot's `ID_Material` belongs to the product's `retetar`.
        3. Creates `ExecutieOperatie` using `Tarif_Orar_Aplicat = $pasCurent->Pret_Ora_Standard`.
        4. Inserts `ConsumMaterial` rows linked to `ID_Executie` and `ID_Intrare`. If remaining total stock of any consumed material drops below `Prag_Minim`, creates an `'Activa'` alert in `alerte_materiale`.
        5. Checks if a next step exists in `pasi_prelucrare` (`Ordine_Executie > current`): if yes, updates `$lot->ID_Pas_Curent` to the next `ID_Pas`; if no (last step completed), sets `$lot->ID_Pas_Curent = null`, `$lot->Stare = 'Finalizata'`, `$lot->Data_Finalizare = now()`.

6. **`ReceptieService.php` (Operator producție — Finished Goods Reception without `ID_Produs` in `receptie`):**
    - `inregistreazaReceptie(Productie $lot, int $cantitate, int $operatorId): Receptie` — Inside `DB::transaction`:
        1. Validates `$lot->Stare === 'Finalizata'` and ensures cumulative received quantity (`SUM(receptie.Cantitate) + $cantitate`) does not exceed `$lot->Cantitate_Planificata`.
        2. Inserts into `receptie` (`ID_Productie`, `ID_Comanda = $lot->ID_Comanda`, `ID_Utilizator = $operatorId`, `Cantitate = $cantitate`) — omitting `ID_Produs` per `alter_schema.sql`.
        3. Resolves `$idProdus = $lot->ID_Produs` and increments `stoc.Cantitate` (`Stoc::firstOrCreate(['ID_Produs' => $idProdus], ['Cantitate' => 0])->increment('Cantitate', $cantitate)`).
        4. Checks if all `Productie` lots of `$lot->ID_Comanda` are `'Finalizata'` and fully received (`SUM(receptie.Cantitate) >= SUM(detalii_comanda.Cantitate_Comandata)`); if so, transitions `Comanda->Stare` from `'Productie'` to `'Finalizata'`.

---

## 2. Routing (`routes/web.php`) & Thin Controllers (`app/Http/Controllers/`)

Define clean routes in `routes/web.php` protected by `auth` and `role:...` middleware, delegating to 5 thin controllers (every action method `<= 20` lines):

- `AuthController`: `showLogin`, `login`, `logout`
- `AdminController`: `index`, `storeUtilizator`, `updateUtilizator`, `toggleActiv`
- `InginerController`: `index`, `storeProdus`, `updateProdus`, `storeMaterial`, `storeIntrareMaterial`
- `ManagerController`: `index`, `storeComanda`, `lanseazaComanda`, `anuleazaComanda`, `livreazaComanda`, `rezolvaAlerta`
- `OperatorController`: `index`, `raporteazaExecutie`, `inregistreazaReceptie`

---

## 3. Phase 3 Verification

- Audit every Service and Controller file to confirm:
    - Zero methods exceed **20 lines**.
    - Zero classes exceed **250 lines**.
    - `php -l` passes on all files in `app/Services/`, `app/Http/Controllers/`, and `routes/web.php`.
