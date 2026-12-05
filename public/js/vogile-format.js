(() => {
    const moneyName = /(?:unit_price|opening_unit_cost|shipping_cost|purchase_discount|sales_discount|nominal|amount|total|cost|price)/i;
    const excluded = /(?:tax_rate|rate|percentage|percent)/i;
    const quantityName = /(?:quantity|stock_quantity)/i;
    const moneySelector = 'input[data-money-format="id"]';

    const parseValue = (value, formatted) => {
        let raw = String(value ?? '').trim().replace(/\s/g, '');
        if (!raw) return '';
        if (formatted) raw = raw.replace(/\./g, '').replace(',', '.');
        else raw = raw.replace(',', '.');
        return raw;
    };
    const formatValue = (value) => {
        const raw = parseValue(value, false);
        if (raw === '' || !Number.isFinite(Number(raw))) return value;
        return new Intl.NumberFormat('id-ID', {
            maximumFractionDigits: 6,
            minimumFractionDigits: 2
        }).format(Number(raw));
    };
    const enhance = (scope = document) => {
        scope.querySelectorAll('input[type="number"]').forEach((input) => {
            const name = input.name || '';
            if (quantityName.test(name)) {
                input.step = '1';
                if (!/opening_stock_quantity|stock_quantity/i.test(name)) input.min = '1';
            }
            if (!moneyName.test(name) || excluded.test(name)) return;
            input.dataset.moneyFormat = 'id';
            input.type = 'text';
            input.inputMode = 'decimal';
            input.autocomplete = 'off';
            input.placeholder ||= '0';
            input.value = formatValue(input.value);
            input.dataset.moneyFormatted = '1';
        });
        scope.querySelectorAll(moneySelector).forEach((input) => {
            if (input.dataset.moneyFormatted !== '1') {
                input.value = formatValue(input.value);
                input.dataset.moneyFormatted = '1';
            }
        });
    };
    const unformatForm = (form) => {
        form.querySelectorAll(moneySelector).forEach((input) => {
            if (input.dataset.moneyFormatted === '1') {
                input.value = parseValue(input.value, true);
                input.dataset.moneyFormatted = '0';
            }
        });
    };
    const formatForm = (form) => {
        form.querySelectorAll(moneySelector).forEach((input) => {
            input.value = formatValue(input.value);
            input.dataset.moneyFormatted = '1';
        });
    };

    document.addEventListener('input', (event) => {
        const input = event.target;
        if (input.matches(moneySelector) && input.dataset.moneyFormatted !== '1') {
            input.value = input.value.replace(/,/g, '.').replace(/[^0-9.\-]/g, '');
        }
        if (input.matches('input[name="rate"], input[name$="[tax_rate]"], input.item-tax-rate')) {
            const number = Number(String(input.value).replace(',', '.'));
            if (Number.isFinite(number)) input.value = String(number);
        }
    });

    document.addEventListener('DOMContentLoaded', () => {
        enhance();
        document.querySelectorAll('input[name="rate"], input[name$="[tax_rate]"], input.item-tax-rate').forEach((input) => {
            const number = Number(String(input.value).replace(',', '.'));
            if (Number.isFinite(number)) input.value = String(number);
        });
        document.querySelectorAll('form').forEach((form) => {
            form.addEventListener('focusin', () => unformatForm(form));
            form.addEventListener('focusout', () => formatForm(form));
            form.addEventListener('submit', () => {
                form.querySelectorAll(moneySelector).forEach((input) => {
                    input.value = parseValue(input.value, input.dataset.moneyFormatted === '1');
                    input.dataset.moneyFormatted = '0';
                });
            }, true);
        });
        document.addEventListener('focusin', (event) => {
            const form = event.target.closest('form');
            if (form) {
                enhance(form);
                unformatForm(form);
            }
        });
    });
})();
