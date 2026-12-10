# 05 — Database Seeders & End-to-End Verification Tests

> **Prerequisite:** Complete `04_BLADE_VIEWS_AND_VANILLA_ASSETS.md`. Remember: **do not** create `db/views/` or `db/queries/` in this phase, and **do not** modify `docs/` or `db/schema/schema.sql`.

## 1. Laravel Seeders (`database/seeders/`) & `db/seed/seed.sql`

Create idempotent Laravel seeders (and mirror the DML inserts into `db/seed/seed.sql`) so the application has immediately testable records across all 4 roles:

1. **`RolSeeder.php`:**
    - Seeds the 4 exact roles into `roluri`:
        - `Administrator`
        - `Inginer_Productie`
        - `Manager_Comenzi`
        - `Operator_Productie`
2. **`UtilizatorSeeder.php`:**
    - Seeds 4 active test users into `utilizatori` using `Hash::make('Parola123!')`:
        - `admin@mes.local` (`Nume`: `"Andrei Popescu"`, role: `Administrator`)
        - `inginer@mes.local` (`Nume`: `"Radu Ionescu"`, role: `Inginer_Productie`)
        - `manager@mes.local` (`Nume`: `"Elena Popa"`, role: `Manager_Comenzi`)
        - `operator@mes.local` (`Nume`: `"Mihai Vlad"`, role: `Operator_Productie`)
3. **`CatalogSeeder.php`:**
    - Seeds sample `materiale` (e.g., `MAT-001` Oțel S235 `kg`, `MAT-002` Aluminiu 6061 `kg`, `MAT-003` Emulsie CNC `litri`).
    - Seeds incoming material lots in `intrari_materiale` (multiple lots for the same material so the Operator lot selector dropdown can be tested directly).
    - Seeds sample `produse` with `Pret_Unitate` populated (e.g., `PRD-001` Flanșă CNC `150.00`, `PRD-002` Ax Pinion `220.00`), their `retetar` BOM links, and ordered `pasi_prelucrare` steps.
4. **`ComenziSeeder.php`:**
    - Seeds 3 sample orders in `comenzi` + `detalii_comanda`:
        - One order in `'Asteptare'` with sufficient material stock (ready to launch).
        - One order in `'Asteptare'` requiring more material than currently in `intrari_materiale` (to test shortage alert generation).
        - One order in `'Productie'` with an active `'In_lucru'` `Productie` lot (ready for Operator step execution and reception).
5. **`DatabaseSeeder.php`:**
    - Calls `RolSeeder`, `UtilizatorSeeder`, `CatalogSeeder`, and `ComenziSeeder` in dependency order.

---

## 2. Automated Feature & Security Tests (`tests/Feature/`)

Write focused PHPUnit tests (keeping every test method `<= 20` lines) verifying all critical business and security rules:

1. **`AuthAndRoleSecurityTest.php`:**
    - Authenticates with `Email` and bcrypt `Parola_Hash`; rejects invalid credentials and inactive accounts (`Activ = 0`).
    - Verifies each of the 4 roles can access only its designated route (`/admin`, `/inginer`, `/manager`, `/operator`) and receives `403` on others.
    - Verifies model-level `HasRoleTablePermissions` blocks unauthorized table writes when acting as a restricted role (e.g., `Operator_Productie` cannot insert into `produse` or `utilizatori`).
    - Verifies `POST` requests without a valid CSRF token return `419`.
2. **`MesWorkflowTest.php`:**
    - **Pricing:** Creating an order pulls `Pret_Unitate` from `produse` into `detalii_comanda` and accurately computes the summed total across multiple products.
    - **Stock Shortage Alert:** Launching an order with insufficient material lots keeps `comenzi.Stare = 'Asteptare'` and inserts an `'Activa'` record in `alerte_materiale`.
    - **Execution & Lot Deduction:** Operator reporting step completion with selected `ID_Intrare` lot and quantity inserts `executii_operatii` and `consum_materiale` and advances `ID_Pas_Curent` (or marks lot `'Finalizata'` after the final step).
    - **Reception & Delivery Stock Gate:** Recording `receptie` (without `ID_Produs` column) increments `stoc.Cantitate` and marks order `'Finalizata'`; attempting delivery when `stoc.Cantitate` is insufficient rolls back with an error, while sufficient `stoc.Cantitate` creates `gestionare_iesiri`, decrements `stoc`, and marks order `'Livrata'`.

---

## 3. Final Pre-Delivery Audit Checklist

Before finishing, verify every item below:

- [ ] `docs/` directory was never read or modified.
- [ ] `db/schema/schema.sql` is untouched; `db/schema/alter_schema.sql` exists and ran cleanly.
- [ ] `db/views/` and `db/queries/` were left untouched for the next phase.
- [ ] All PHP classes use `PascalCase` and match their file names; all methods/functions are `<= 20` lines; all files/classes are `<= 250` lines.
- [ ] Zero external CSS/JS libraries exist anywhere in `resources/views/` or `public/`.
- [ ] `php artisan test` passes all security and workflow tests.
