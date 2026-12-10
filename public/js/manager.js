(function () {
    'use strict';

    const money = new Intl.NumberFormat('ro-RO', {
        minimumFractionDigits: 2,
        maximumFractionDigits: 2,
    });

    function lineValues(row) {
        const select = row.querySelector('[data-field="produs"]');
        const cantitate = parseFloat(row.querySelector('[data-field="cantitate"]').value || '0');
        const option = select.options[select.selectedIndex];
        const pret = option ? parseFloat(option.dataset.price || '0') : 0;

        return { total: cantitate * pret, pret };
    }

    function updateRow(row) {
        const values = lineValues(row);
        row.querySelector('[data-line-price]').textContent = money.format(values.pret) + ' lei/buc';
        row.querySelector('[data-line-total]').textContent = money.format(values.total) + ' lei';
    }

    function updateTotals() {
        let total = 0;
        document.querySelectorAll('[data-comanda-line]').forEach((row) => {
            updateRow(row);
            total += lineValues(row).total;
        });
        const target = document.getElementById('comanda-total');
        if (target) {
            target.textContent = money.format(total) + ' lei';
        }
    }

    function bindLine(row) {
        row.querySelectorAll('[data-field]').forEach((field) => {
            field.addEventListener('input', updateTotals);
            field.addEventListener('change', updateTotals);
        });
    }

    function addLine() {
        const row = window.Ui.addDynamicRow(
            document.getElementById('comenzi-linii'),
            'comanda-line-template'
        );
        if (row) {
            bindLine(row);
        }
        updateTotals();
    }

    function init() {
        const container = document.getElementById('comenzi-linii');
        if (!container) {
            return;
        }
        document.querySelectorAll('[data-add-comanda]').forEach((button) => {
            button.addEventListener('click', addLine);
        });
        document.querySelectorAll('[data-comanda-line]').forEach(bindLine);
        if (!container.querySelector('[data-row]')) {
            addLine();
        } else {
            updateTotals();
        }
    }

    document.addEventListener('rows:changed', updateTotals);
    document.addEventListener('DOMContentLoaded', init);
})();
