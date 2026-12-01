document.addEventListener('DOMContentLoaded', () => {
    const form = document.querySelector('[data-promotion-form]');

    if (!form) {
        return;
    }

    const methods = [...form.querySelectorAll('input[name="application_method"]')];
    const type = form.querySelector('[data-promotion-type]');
    const couponRuleField = form.querySelector('[data-coupon-rule-field]');
    const codeField = form.querySelector('[data-code-field]');
    const codeInput = codeField?.querySelector('input');
    const seasonField = form.querySelector('[data-season-field]');
    const seasonSelect = form.querySelector('[data-season-select]');
    const advanceField = form.querySelector('[data-advance-field]');
    const advanceInput = advanceField?.querySelector('input');
    const minimumNightsInput = form.querySelector('[data-minimum-nights]');
    const minimumStayNote = form.querySelector('[data-minimum-stay-note]');
    const periodFields = [...form.querySelectorAll('[data-period-field]')];
    const periodMarkers = [...form.querySelectorAll('[data-season-required-marker]')];
    const periodNote = form.querySelector('[data-season-period-note]');
    const detailsHeading = form.querySelector('[data-details-heading]');
    const nameLabel = form.querySelector('[data-name-label]');
    const primarySubmit = form.querySelector('[data-primary-submit]');
    const editing = form.dataset.editing === 'true';
    const seasonDefinitions = JSON.parse(form.dataset.seasonDefinitions || '{}');

    const checkedMethod = () => methods.find((method) => method.checked)?.value;
    const pad = (value) => String(value).padStart(2, '0');
    const dateTimeValue = (date) => [
        date.getFullYear(),
        '-',
        pad(date.getMonth() + 1),
        '-',
        pad(date.getDate()),
        'T',
        pad(date.getHours()),
        ':',
        pad(date.getMinutes()),
    ].join('');

    const periodForSeason = (season) => {
        const definition = seasonDefinitions[season];

        if (!definition) {
            return null;
        }

        const today = new Date();
        today.setHours(0, 0, 0, 0);
        const periods = [today.getFullYear() - 1, today.getFullYear(), today.getFullYear() + 1]
            .map((startYear) => {
                const crossesYear = definition.end_month < definition.start_month;
                const endYear = crossesYear ? startYear + 1 : startYear;
                const startsAt = new Date(startYear, definition.start_month - 1, definition.start_day, 0, 0, 0);
                const endsAt = definition.end_day === null
                    ? new Date(endYear, definition.end_month, 0, 23, 59, 59)
                    : new Date(endYear, definition.end_month - 1, definition.end_day, 23, 59, 59);

                return { startsAt, endsAt };
            })
            .filter((period) => period.endsAt >= today)
            .sort((left, right) => left.startsAt - right.startsAt);

        return periods[0] || null;
    };

    const syncSeasonDates = () => {
        const period = periodForSeason(seasonSelect.value);

        if (!period) {
            periodFields.forEach((field) => {
                field.value = '';
            });
            periodNote.textContent = '';
            return;
        }

        periodFields[0].value = dateTimeValue(period.startsAt);
        periodFields[1].value = dateTimeValue(period.endsAt);
        const seasonLabel = seasonSelect.options[seasonSelect.selectedIndex]?.text || 'the selected season';
        periodNote.textContent = `Automatically set for ${seasonLabel}.`;
    };

    const syncFields = () => {
        const automatic = checkedMethod() === 'automatic';
        const earlyBird = !automatic && type.value === 'early_bird';
        const fixedMinimum = !automatic && type.value === 'weekly'
            ? Number(minimumNightsInput.dataset.weeklyMinimum)
            : (!automatic && type.value === 'monthly'
                ? Number(minimumNightsInput.dataset.monthlyMinimum)
                : null);

        detailsHeading.textContent = automatic ? 'Seasonal discount details' : 'Coupon details';
        nameLabel.textContent = automatic ? 'Discount name' : 'Promotion name';

        codeField.hidden = automatic;
        codeInput.disabled = automatic;
        codeInput.required = !automatic;

        seasonField.hidden = !automatic;
        seasonSelect.disabled = !automatic;
        seasonSelect.required = automatic;

        couponRuleField.hidden = automatic;
        type.disabled = automatic;
        type.required = !automatic;

        advanceField.hidden = !earlyBird;
        advanceInput.disabled = !earlyBird;
        advanceInput.required = earlyBird;

        minimumNightsInput.readOnly = fixedMinimum !== null;
        minimumNightsInput.setAttribute('aria-readonly', fixedMinimum !== null ? 'true' : 'false');
        minimumStayNote.hidden = fixedMinimum === null;

        if (fixedMinimum !== null) {
            minimumNightsInput.value = fixedMinimum;
            minimumStayNote.textContent = `Fixed at ${fixedMinimum} nights for this coupon type.`;
        }

        periodFields.forEach((field) => {
            field.required = automatic;
            field.readOnly = automatic;
            field.setAttribute('aria-readonly', automatic ? 'true' : 'false');
        });
        periodMarkers.forEach((marker) => {
            marker.hidden = !automatic;
        });
        periodNote.hidden = !automatic;

        if (automatic) {
            syncSeasonDates();
        }

        primarySubmit.textContent = automatic
            ? (editing ? 'Save seasonal discount' : 'Activate seasonal discount')
            : (editing ? 'Save promotion' : 'Activate promotion');
    };

    methods.forEach((method) => method.addEventListener('change', syncFields));
    type.addEventListener('change', syncFields);
    seasonSelect.addEventListener('change', syncSeasonDates);
    syncFields();
});
