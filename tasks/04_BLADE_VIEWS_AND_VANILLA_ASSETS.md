# 04 — Blade Views, Pure Vanilla CSS & Modular Vanilla JS

> **Prerequisite:** Complete `03_SERVICES_AND_CONTROLLERS.md`. **Strict Rule:** Zero external CSS/JS libraries, frameworks, or CDNs. Every Blade file, CSS file, and JS module must stay `<= 250` lines, and every JS function `<= 20` lines.

## 1. Blade Template Architecture (`resources/views/`)

Split the UI into modular partials so no single template grows bloated:

```text
resources/views/
├── layouts/
│   └── app.blade.php               # HTML5 shell, CSRF meta tag, /css/app.css, role navbar, flash alerts
├── partials/
│   ├── navbar.blade.php            # Displays user's Nume (username), role badge, and Logout POST form (@csrf)
│   └── flash.blade.php             # Renders session success, validation error list, and stock deficit banners
├── auth/
│   └── login.blade.php             # Login form (Email + password + @csrf)
├── admin/
│   ├── index.blade.php             # Tab container for Users & Roles
│   └── partials/
│       ├── user_form.blade.php     # Create/Edit user form
│       └── user_table.blade.php    # Users list with role selector & Active/Inactive toggle
├── inginer/
│   ├── index.blade.php             # Product catalog, BOM & routing builder, Materials & Lot entries
│   └── partials/
│       ├── produs_form.blade.php   # Product (Cod, Nume, Pret_Unitate) + dynamic BOM rows + dynamic Step rows
│       ├── produse_table.blade.php # Existing products with BOM & steps summary
│       └── materiale_panel.blade.php # Raw materials list (computed stock vs Prag_Minim) + Lot entry form
├── manager/
│   ├── index.blade.php             # Order registration, Order tracking table, Shortage alerts
│   └── partials/
│       ├── comanda_form.blade.php  # Client, Deadline, dynamic product lines with live auto-summed Pret_Total
│       ├── comenzi_table.blade.php # Status badges + contextual buttons ([Pune in productie], [Livreaza], [Anuleaza])
│       └── alerte_panel.blade.php  # Active material shortage alerts with [Marcheaza Rezolvata] action
└── operator/
    ├── index.blade.php             # Active lots workbench, Step execution reporting, Finished goods reception
    └── partials/
        ├── loturi_lista.blade.php  # In_lucru & Finalizata production lots with current step details
        ├── executie_form.blade.php # Timp_Prelucrare, Cantitate_Buna, Rebuturi + dynamic Lot (ID_Intrare) & Quantity rows
        └── receptie_form.blade.php # Finished lot selector (ID_Productie) + Cantitate input (no ID_Produs needed)
```

### Mandatory UI Details

- **Display Name:** Always display `{{ auth()->user()->Nume }}` in the top navigation bar and operator/manager attribution columns, while authenticating with `Email`.
- **Operator Material Consumption Fields:** In `operator/partials/executie_form.blade.php`, render dynamic consumption rows containing:
    1. A `<select>` dropdown of available incoming material lots (`ID_Intrare` from `intrari_materiale` where remaining lot quantity $> 0$, showing `Material Nume — Lot #ID_Intrare (Document) | Disponibil: X UM`).
    2. A numeric `<input type="number" step="0.0001">` for **Cantitate consumată** (plus optional rebut quantity).
- **Manager Live Total Price Calculation:** In `manager/partials/comanda_form.blade.php`, display each product's `Pret_Unitate` from `produse`, allow adding multiple product lines, and dynamically display the summed order total (`Pret_Total`) in real time via vanilla JS while computing the authoritative sum server-side in `ComandaService`.

---

## 2. Pure Vanilla CSS (`public/css/`)

Split styles cleanly so each stylesheet stays under `200` lines:

- **`public/css/variables.css`:** CSS custom properties (`:root` palette, spacing scale, typography, border radius, semantic status colors for `Asteptare`/`Planificata`, `Productie`/`In_lucru`, `Finalizata`, `Livrata`, `Anulata`/`Activa`).
- **`public/css/layout.css`:** Top navigation bar, responsive 2-column grid panels, cards, tables, modals, and alert banners.
- **`public/css/components.css`:** Form controls, buttons (`primary`, `success`, `danger`, `secondary`), status pills, and numeric alignment utilities.

---

## 3. Modular Pure Vanilla JavaScript (`public/js/`)

Keep every JS file `<= 150` lines and every function `<= 20` lines. Use safe DOM APIs (`document.createElement`, `textContent`, `cloneNode`)—never unsanitized `innerHTML`:

- **`public/js/ui.js`:** Tab switching (`data-tab` / `data-panel`), dynamic row cloning/removal helpers (`addDynamicRow`, `removeDynamicRow`), and client-side numeric/date pre-validation.
- **`public/js/inginer.js`:** Adds/removes BOM (`retetar`) rows and ordered routing step (`pasi_prelucrare`) rows in `produs_form.blade.php`, auto-incrementing `Ordine_Executie`.
- **`public/js/manager.js`:** Adds/removes order product lines in `comanda_form.blade.php` and recalculates the live summed order price ($\sum \text{Cantitate} \times \text{Pret\_Unitate}$).
- **`public/js/operator.js`:** Populates/clones material lot consumption rows (`ID_Intrare` selector + `Cantitate_Consumata` input) and validates that entered quantity does not exceed the selected lot's remaining balance before submit.

---

## 4. Phase 4 Verification

- Verify zero `<link>` or `<script>` tags reference external CDNs or third-party frameworks.
- Verify every Blade, CSS, and JS file is `<= 250` lines and every JS function is `<= 20` lines.
