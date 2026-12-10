# 01 — Full Laravel Rebuild, `.env` Separation & Schema Alteration

> **Prerequisite:** Obey all rules in `00_MASTER_NORMS_AND_GUARDRAILS.md`. Never touch `docs/` or overwrite `db/schema/sistem_productie.sql`.

## 1. Safe Rebuild of Full Laravel 11 Structure

The workspace currently contains only standalone `illuminate/database` plus legacy custom folders (`app/Models`, `app/Public`, `app/Views`, root `database.php`, root `index.php`) alongside `docs/` and `db/`.

1. **Preserve Existing Folders:**
   - Keep `docs/` completely untouched.
   - Keep `db/` (including `db/schema/`, `db/seed/`, `db/views/`, `db/procedures/`, `db/queries/`, `db/diagrams/`) intact.
   - Remove legacy custom files (`database.php`, root `index.php`, `app/Public/`, `app/Views/`) once replaced by the standard Laravel 11 directory layout (`app/`, `bootstrap/`, `config/`, `database/`, `public/`, `resources/views/`, `routes/`, `storage/`, `tests/`).
2. **Initialize Full Laravel 11 Skeleton:**
   - Install/scaffold full `laravel/framework` (^11.0) in the project root so native Laravel security features (`Illuminate\Auth`, `Illuminate\Session`, `VerifyCsrfToken`, `RateLimiter`, `Hash`, `Validator`, `Blade`) are active.
   - Configure `composer.json` PSR-4 autoloading (`"App\\": "app/"`, `"Database\\Seeders\\": "database/seeders/"`).
   - Do **not** run `php artisan migrate` against default Laravel tables (`users`, `cache`, `jobs`) because `sistem_productie` already has its own DDL schema. Remove or disable default Laravel migration files in `database/migrations/` so the existing database is never altered unexpectedly.

---

## 2. Database Connection Separation (`.env` + `config/database.php`)

Connection credentials must live exclusively in `.env` (which remains listed in `.gitignore`), while `config/database.php` reads them via `env()`:

1. **`.env` (and `.env.example` template with blank password):**
   - `APP_NAME="Sistem MES"`
   - `APP_ENV=local`
   - `APP_KEY=` (generated via `php artisan key:generate`)
   - `APP_DEBUG=true`
   - `APP_URL=http://localhost:8000`
   - `DB_CONNECTION=mysql`
   - `DB_HOST=127.0.0.1`
   - `DB_PORT=3306`
   - `DB_DATABASE=sistem_productie`
   - `DB_USERNAME=root`
   - `DB_PASSWORD=`
   - `SESSION_DRIVER=file`
   - `SESSION_LIFETIME=120`
   - `SESSION_HTTP_ONLY=true`
   - `SESSION_SAME_SITE=strict`
2. **`config/database.php`:**
   - Configure the `mysql` connection using `env('DB_HOST', '127.0.0.1')`, `env('DB_PORT', '3306')`, `env('DB_DATABASE', 'sistem_productie')`, `env('DB_USERNAME', 'root')`, `env('DB_PASSWORD', '')`, `charset => 'utf8mb4'`, `collation => 'utf8mb4_unicode_ci'`, `strict => true`.

---

## 3. Targeted Database Schema Alteration (`db/schema/alter_sistem_productie.sql`)

Create `db/schema/alter_sistem_productie.sql` (without altering `db/schema/sistem_productie.sql`) and execute it once on `sistem_productie` to apply these two required adjustments:

1. **Move Unit Price to `produse`:**
   - Add column `Pret_Unitate DECIMAL(14,4) NOT NULL DEFAULT 0` to `produse` (after `Nume`) with constraint `chk_produse_pret CHECK (Pret_Unitate >= 0)`.
   - Keep `detalii_comanda.Pret_Unitate` (or line value) populated automatically from `produse.Pret_Unitate` when adding order items so that the order's total price is always calculated as $\sum (\text{Cantitate\_Comandata} \times \text{Pret\_Unitate})$ across all products in that order.
2. **Simplify `receptie` (Omit `ID_Produs`):**
   - Drop the composite foreign key `fk_receptie_productie`, drop index `idx_receptie_productie`, and drop column `ID_Produs` from `receptie` (since `ID_Productie` already identifies `(ID_Comanda, ID_Produs)` in `productie`).
   - Re-add foreign key `fk_receptie_productie` referencing `productie(ID_Productie) ON DELETE RESTRICT ON UPDATE RESTRICT` (and `fk_receptie_comanda` referencing `comenzi(ID_Comanda)`).
3. **Keep `materiale` Lot Logic Unchanged:**
   - Do **not** add a `Cantitate_Disponibila` column to `materiale`. Material stock remains derived from `intrari_materiale` minus `consum_materiale`.

---

## 4. Phase 1 Verification

- Confirm `docs/` and `db/schema/sistem_productie.sql` are untouched.
- Confirm `.env` is ignored by Git and `php artisan about` / a quick Tinker check connects cleanly to `sistem_productie` with the altered `produse` and `receptie` columns.
