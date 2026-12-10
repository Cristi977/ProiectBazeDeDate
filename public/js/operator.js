(function () {
    'use strict';

    function selectedOption(select) {
        return select.options[select.selectedIndex];
    }

    function optionRemaining(select) {
        const option = selectedOption(select);
        return option ? parseFloat(option.dataset.remaining || '0') : 0;
    }

    function consumedFor(select) {
        let total = 0;
        document.querySelectorAll('#consum-loturi [data-field="intrare"]').forEach((item) => {
            if (item.value === select.value) {
                const row = item.closest('[data-row]');
                total += parseFloat(row.querySelector('[data-field="cantitate"]').value || '0');
            }
        });
        return total;
    }

    function updateRow(row) {
        const select = row.querySelector('[data-field="intrare"]');
        const input = row.querySelector('[data-field="cantitate"]');
        const remaining = optionRemaining(select);
        const option = selectedOption(select);
        const unit = option ? option.dataset.unit || '' : '';
        const target = row.querySelector('[data-lot-balance]');
        if (target) {
            target.textContent = 'Disponibil: ' + remaining + ' ' + unit;
        }
        input.max = String(remaining);
        validateConsumuri();
    }

    function bindRow(row) {
        const select = row.querySelector('[data-field="intrare"]');
        const input = row.querySelector('[data-field="cantitate"]');
        select.addEventListener('change', () => updateRow(row));
        input.addEventListener('input', () => updateRow(row));
        updateRow(row);
    }

    function addConsumRow() {
        const row = window.Ui.addDynamicRow(
            document.getElementById('consum-loturi'),
            'consum-lot-template'
        );
        if (row) {
            bindRow(row);
        }
        return row;
    }

    function validateSelect(select) {
        const row = select.closest('[data-row]');
        const input = row.querySelector('[data-field="cantitate"]');
        input.setCustomValidity('');
        if (!select.value) {
            input.setCustomValidity('Selecteaza un lot de material.');
            return false;
        }
        if (parseFloat(input.value || '0') <= 0) {
            input.setCustomValidity('Cantitatea consumata trebuie sa fie pozitiva.');
            return false;
        }
        if (consumedFor(select) > optionRemaining(select)) {
            input.setCustomValidity('Cantitatea depaseste stocul ramas din lot.');
            return false;
        }
        return true;
    }

    function validateConsumuri() {
        let valid = true;
        document.querySelectorAll('#consum-loturi [data-field="intrare"]').forEach((select) => {
            if (!validateSelect(select)) {
                valid = false;
            }
        });
        return valid;
    }

    function initAddButtons() {
        document.querySelectorAll('[data-add-consum]').forEach((button) => {
            button.addEventListener('click', addConsumRow);
        });
    }

    function initSubmit(form) {
        form.addEventListener('submit', (event) => {
            if (!validateConsumuri()) {
                event.preventDefault();
                form.reportValidity();
            }
        });
    }

    function init() {
        const form = document.getElementById('executie-form');
        if (!form) {
            return;
        }
        initAddButtons();
        document.querySelectorAll('#consum-loturi [data-row]').forEach(bindRow);
        initSubmit(form);
    }

    document.addEventListener('DOMContentLoaded', init);
})();
