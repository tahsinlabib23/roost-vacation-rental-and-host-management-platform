document.addEventListener('DOMContentLoaded', () => {
    const form = document.querySelector('[data-promotion-form]');

    if (!form) {
        return;
    }

    const methods = [...form.querySelectorAll('input[name="application_method"]')];
    const type = form.querySelector('[data-promotion-type]');
    const codeField = form.querySelector('[data-code-field]');
    const codeInput = codeField?.querySelector('input');
    const advanceField = form.querySelector('[data-advance-field]');
    const advanceInput = advanceField?.querySelector('input');
    const periodFields = [...form.querySelectorAll('[data-period-field]')];

    const checkedMethod = () => methods.find((method) => method.checked)?.value;

    const syncFields = (source) => {
        if (source === 'method' && checkedMethod() === 'automatic') {
            type.value = 'seasonal';
        }

        if (source === 'type') {
            const requiredMethod = type.value === 'seasonal' ? 'automatic' : 'code';
            const method = methods.find((item) => item.value === requiredMethod);

            if (method) {
                method.checked = true;
            }
        }

        const automatic = checkedMethod() === 'automatic';
        const earlyBird = type.value === 'early_bird';

        codeField.hidden = automatic;
        codeInput.disabled = automatic;
        codeInput.required = !automatic;
        advanceField.hidden = !earlyBird;
        advanceInput.disabled = !earlyBird;
        advanceInput.required = earlyBird;
        periodFields.forEach((field) => {
            field.required = automatic;
        });
    };

    methods.forEach((method) => method.addEventListener('change', () => syncFields('method')));
    type.addEventListener('change', () => syncFields('type'));
    syncFields('initial');
});
