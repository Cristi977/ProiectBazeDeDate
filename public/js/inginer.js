(function () {
    'use strict';

    function updateStepNumbers() {
        document.querySelectorAll('[data-step-number]').forEach((cell, index) => {
            cell.textContent = String(index + 1);
        });
    }

    function addRetetarRow(item) {
        const row = window.Ui.addDynamicRow(
            document.getElementById('retetar-rows'),
            'retetar-template'
        );
        if (row && item) {
            row.querySelector('[data-field="material"]').value = String(item.ID_Material);
            row.querySelector('[data-field="cantitate"]').value = item.Cantitate_Standard;
        }
        return row;
    }

    function addPasRow(item) {
        const row = window.Ui.addDynamicRow(document.getElementById('pasi-rows'), 'pas-template');
        if (row && item) {
            row.querySelector('[data-field="nume"]').value = item.Nume_Proces;
            row.querySelector('[data-field="timp"]').value = item.Timp_Standard;
            row.querySelector('[data-field="pret"]').value = item.Pret_Ora_Standard;
            row.querySelector('[data-field="masina"]').value = item.Masina || '';
        }
        updateStepNumbers();
        return row;
    }

    function clearRows(containerId) {
        const container = document.getElementById(containerId);
        if (container) {
            container.replaceChildren();
        }
    }

    function setValue(id, value) {
        const field = document.getElementById(id);
        if (field) {
            field.value = value;
        }
    }

    function populate(produs, action) {
        const form = document.getElementById('produs-form');
        const method = document.getElementById('produs-method');
        form.action = action;
        method.disabled = false;
        method.value = 'PUT';
        setValue('produs-id', produs.id);
        setValue('produs-cod', produs.cod);
        setValue('produs-nume', produs.nume);
        setValue('produs-pret', produs.pret);
        document.getElementById('produs-activ').checked = Boolean(produs.activ);
        clearRows('retetar-rows');
        clearRows('pasi-rows');
        produs.retetar.forEach(addRetetarRow);
        produs.pasi.forEach(addPasRow);
        updateStepNumbers();
        form.scrollIntoView({ behavior: 'smooth', block: 'start' });
    }

    function resetForm() {
        const form = document.getElementById('produs-form');
        const method = document.getElementById('produs-method');
        form.action = form.dataset.storeAction;
        method.disabled = true;
        method.value = 'PUT';
        setValue('produs-id', '');
        setValue('produs-cod', '');
        setValue('produs-nume', '');
        setValue('produs-pret', '');
        document.getElementById('produs-activ').checked = true;
        clearRows('retetar-rows');
        clearRows('pasi-rows');
        addRetetarRow();
        addPasRow();
    }

    function initEditButtons() {
        document.querySelectorAll('[data-edit-produs]').forEach((button) => {
            button.addEventListener('click', () => {
                populate(JSON.parse(button.dataset.produs), button.dataset.action);
            });
        });
    }

    function initAddButtons() {
        document.querySelectorAll('[data-add-retetar]').forEach((button) => {
            button.addEventListener('click', () => addRetetarRow());
        });
        document.querySelectorAll('[data-add-pas]').forEach((button) => {
            button.addEventListener('click', () => addPasRow());
        });
        document.querySelectorAll('[data-reset-produs]').forEach((button) => {
            button.addEventListener('click', resetForm);
        });
    }

    function init() {
        if (!document.getElementById('produs-form')) {
            return;
        }
        initAddButtons();
        initEditButtons();
        if (!document.querySelector('#retetar-rows [data-row]')) {
            addRetetarRow();
        }
        if (!document.querySelector('#pasi-rows [data-row]')) {
            addPasRow();
        }
    }

    document.addEventListener('rows:changed', updateStepNumbers);
    document.addEventListener('DOMContentLoaded', init);
})();
