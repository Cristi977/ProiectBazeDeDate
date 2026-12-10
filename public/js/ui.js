(function () {
    'use strict';

    function activateTab(button) {
        const target = button.dataset.tab;
        document.querySelectorAll('[data-tab]').forEach((item) => {
            const active = item === button;
            item.classList.toggle('is-active', active);
            item.setAttribute('aria-selected', active ? 'true' : 'false');
        });
        document.querySelectorAll('[data-panel]').forEach((panel) => {
            panel.hidden = panel.dataset.panel !== target;
        });
    }

    function initTabs() {
        document.querySelectorAll('[data-tab]').forEach((button) => {
            button.addEventListener('click', () => activateTab(button));
        });
    }

    function reindexRows(container) {
        Array.from(container.querySelectorAll('[data-row]')).forEach((row, index) => {
            row.dataset.rowIndex = String(index);
            row.querySelectorAll('[data-name]').forEach((field) => {
                const name = field.dataset.name.split('__INDEX__').join(String(index));
                field.name = name;
                if (field.id) {
                    field.id = name.replace(/[\[\]]/g, '-');
                }
            });
        });
    }

    function addDynamicRow(container, templateId) {
        const template = document.getElementById(templateId);
        if (!template || !container) {
            return null;
        }
        container.appendChild(template.content.cloneNode(true));
        reindexRows(container);
        document.dispatchEvent(new CustomEvent('rows:changed'));
        return container.lastElementChild;
    }

    function removeDynamicRow(button) {
        const row = button.closest('[data-row]');
        const container = row ? row.parentElement : null;
        if (row) {
            row.remove();
        }
        if (container) {
            reindexRows(container);
            document.dispatchEvent(new CustomEvent('rows:changed'));
        }
    }

    function initRemoveButtons() {
        document.addEventListener('click', (event) => {
            const button = event.target.closest('[data-remove-row]');
            if (button) {
                removeDynamicRow(button);
            }
        });
    }

    function validateDateRange(form) {
        const start = form.querySelector('[data-date-start]');
        const end = form.querySelector('[data-date-end]');
        if (!start || !end) {
            return true;
        }
        end.setCustomValidity('');
        if (start.value && end.value && end.value < start.value) {
            end.setCustomValidity('Termenul limita nu poate fi anterior datei inregistrarii.');
            return false;
        }
        return true;
    }

    function validateNumbers(form) {
        let valid = true;
        form.querySelectorAll('input[type="number"]').forEach((input) => {
            input.setCustomValidity('');
            if (input.value !== '' && Number(input.value) < 0) {
                input.setCustomValidity('Valoarea nu poate fi negativa.');
                valid = false;
            }
        });
        return valid;
    }

    function initFormValidation() {
        document.querySelectorAll('form[data-validate]').forEach((form) => {
            form.addEventListener('submit', (event) => {
                const valid = validateDateRange(form) && validateNumbers(form);
                if (!valid) {
                    event.preventDefault();
                    form.reportValidity();
                }
            });
        });
    }

    function initConfirmations() {
        document.addEventListener('submit', (event) => {
            if (!(event.target instanceof Element)) {
                return;
            }
            const form = event.target.closest('form[data-confirm]');
            if (form && !window.confirm(form.dataset.confirm)) {
                event.preventDefault();
            }
        });
    }

    function init() {
        initTabs();
        initRemoveButtons();
        initFormValidation();
        initConfirmations();
    }

    document.addEventListener('DOMContentLoaded', init);
    window.Ui = { addDynamicRow, removeDynamicRow, reindexRows };
})();
