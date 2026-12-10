# 00 — Master Guardrails, Architecture Lock & Coding Norms (`sistem_productie`)

## 1. Non-Negotiable Sandbox & File Protection Rules

You are executing tasks inside the `ProiectBazeDeDate` project directory. Follow every boundary rule strictly:

1. **Workspace Isolation:**
   - Read, create, and modify files **exclusively** inside the `ProiectBazeDeDate` root directory.
   - **NEVER** inspect, list, read, or reference any path outside `ProiectBazeDeDate` (no `../` traversal, no web server configs, no parent folders).
2. **Protected Directories & Deferred Scope:**
   - **`docs/` (STRICTLY READ-OFF / UNTOUCHED):** Never read, list, modify, move, or delete anything inside `docs/`.
   - **`db/schema/sistem_productie.sql` (LOCKED):** Do not overwrite or delete the base DDL file. Schema adjustments are applied exclusively via `db/schema/alter_sistem_productie.sql.sql`.
   - **`db/views/` & `db/queries/` (DEFERRED):** Do not create SQL views or analytical report queries in this phase.
3. **Stop-on-Conflict Rule:**
   - If you encounter any schema mismatch, missing column, or ambiguous requirement while executing a task file, **stop immediately** and ask the user before writing workarounds.
4. **Git Operations Forbidden:**
   - **NEVER** execute `git commit`, `git push`, `git reset`, `git checkout`, or any repository history-modifying Git commands. Leave all created and modified files unstaged in the local working directory for manual review by the user.

---

## 2. Technology Stack & Frontend Constraints

1. **Backend Framework:** Full **Laravel 11** application skeleton (PHP 8.2+) connected to MySQL database `sistem_productie`.
2. **Views & Frontend Assets (Strict Vanilla Policy):**
   - Views must be server-rendered **Laravel Blade (`.blade.php`)** templates.
   - Styling and client-side interactivity must use **100% pure vanilla CSS** (`public/css/*.css`) and **100% pure vanilla JavaScript** (`public/js/*.js`).
   - **FORBIDDEN:** Bootstrap, Tailwind CSS, jQuery, Alpine.js, Vue, React, Vite/npm frontend bundles, or external CDN links/fonts/icons. Everything must run directly via PHP (`php artisan serve` or local Apache/Nginx) with zero Node.js build steps.

---

## 3. Standardized Coding Norms (Mandatory Across All Files)

Every file generated in Phases `01` through `05` MUST satisfy these engineering standards:

1. **Naming Conventions:**
   - **Classes, Interfaces, Traits, Enums:** `PascalCase` starting with a capital letter (`Utilizator`, `ComandaController`, `LivrareService`, `HasRoleTablePermissions`).
   - **PHP Class Files:** Exact `1:1` match with the class name (`app/Models/Utilizator.php`, `app/Services/LivrareService.php`).
   - **Methods, Functions & Variables:** `camelCase` (`calculeazaPretTotal()`, `verificaStocDisponibil()`, `$cantitateComandata`).
   - **Database Columns (Eloquent attributes):** Preserve exact SQL DDL column names (`ID_Utilizator`, `Email`, `Parola_Hash`, `Pret_Unitate`, `ID_Intrare`).
   - **Intuitive File Naming:** File names must clearly state their domain role (`CatalogProduseController.php`, `ExecutieOperatieService.php`, `StocInsuficientException.php`).
2. **Strict Method & Function Length (`<= 20 lines`):**
   - No PHP method, closure, or JavaScript function should exceed **20 lines of code**.
   - Decompose any multi-step operation into small, single-responsibility private helper methods or dedicated Service methods.
3. **Strict Class & File Size (`<= 250 lines` / max 10 screens):**
   - No PHP class, Blade template, CSS file, or JS module may exceed **250 lines** (approx. 10 editor screens).
   - Whenever a controller, service, model, view, or asset grows complex, split it immediately into smaller focused files (e.g., separate `FormRequest` classes, domain `Services`, Blade `partials/`, and role-specific JS modules).
4. **Testability & Separation of Concerns:**
   - Controllers must remain thin HTTP adapters (validate request $\rightarrow$ call Service $\rightarrow$ return redirect or JSON).
   - All business rules, stock checks, pricing calculations, and `DB::transaction` blocks live inside `app/Services/` classes with constructor/method dependency injection so they can be unit- and feature-tested cleanly.

---

## 4. Sequential Execution Plan

Execute the instruction files strictly in this order, verifying each step before proceeding:

1. `01_LARAVEL_REBUILD_AND_DB_CONFIG.md` — Rebuild full Laravel 11 structure while preserving `docs/` and `db/`, configure `.env` + `config/database.php`, and apply `db/schema/alter_sistem_productie.sql`.
2. `02_MODELS_AND_SECURITY_LAYER.md` — Create all 14 Eloquent models, model-level role table permissions, Laravel auth (`Email` login / `Nume` display), RBAC middleware, CSRF, and FormRequests.
3. `03_SERVICES_AND_CONTROLLERS.md` — Build domain Services (`<= 20` lines/method) and thin role Controllers for all 4 roles (`Administrator`, `Inginer_Productie`, `Manager_Comenzi`, `Operator_Productie`).
4. `04_BLADE_VIEWS_AND_VANILLA_ASSETS.md` — Build Blade layouts/dashboards and modular vanilla CSS/JS interfaces.
5. `05_SEEDERS_AND_VERIFICATION.md` — Create Laravel seeders for the 4 roles and sample data, plus PHPUnit security & workflow tests.
