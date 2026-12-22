document.addEventListener('DOMContentLoaded', () => {
    const search = document.querySelector('[data-property-search]');

    if (!search) {
        return;
    }

    const form = search.closest('form');
    const input = search.querySelector('[data-property-search-input]');
    const propertyId = form.elements.namedItem('property_id');
    const results = search.querySelector('[data-property-results]');
    const empty = search.querySelector('[data-property-empty]');
    const options = [...search.querySelectorAll('[data-property-option]')];
    let visibleOptions = options;
    let activeIndex = -1;

    const normalized = (value) => value.trim().toLocaleLowerCase();

    const closeResults = () => {
        results.hidden = true;
        input.setAttribute('aria-expanded', 'false');
        activeIndex = -1;
        options.forEach((option) => {
            option.classList.remove('is-active');
            option.setAttribute('aria-selected', 'false');
        });
    };

    const openResults = () => {
        results.hidden = false;
        input.setAttribute('aria-expanded', 'true');
    };

    const activateOption = (index) => {
        options.forEach((option) => {
            option.classList.remove('is-active');
            option.setAttribute('aria-selected', 'false');
        });

        if (visibleOptions.length === 0) {
            activeIndex = -1;
            return;
        }

        activeIndex = Math.max(0, Math.min(index, visibleOptions.length - 1));
        const active = visibleOptions[activeIndex];
        active.classList.add('is-active');
        active.setAttribute('aria-selected', 'true');
        active.scrollIntoView({ block: 'nearest' });
    };

    const filterOptions = () => {
        const query = normalized(input.value);

        visibleOptions = options.filter((option) => {
            const matches = normalized(option.dataset.propertySearchText).includes(query);
            option.hidden = !matches;
            return matches;
        });

        empty.hidden = visibleOptions.length !== 0;
        activeIndex = -1;
        openResults();
    };

    const selectOption = (option) => {
        input.value = option.dataset.propertyLabel;
        propertyId.value = option.dataset.propertyId;
        input.setCustomValidity('');
        closeResults();
    };

    const syncProperty = () => {
        const matches = options.filter(
            (option) => normalized(option.dataset.propertyLabel) === normalized(input.value),
        );
        const selected = matches.find((option) => option.dataset.propertyId === propertyId.value)
            ?? (matches.length === 1 ? matches[0] : null);

        propertyId.value = selected?.dataset.propertyId || '';
        input.setCustomValidity(propertyId.value ? '' : 'Choose a property from the suggestions.');
    };

    input.addEventListener('input', () => {
        propertyId.value = '';
        input.setCustomValidity('');
        filterOptions();
    });
    input.addEventListener('focus', filterOptions);
    input.addEventListener('keydown', (event) => {
        if (event.key === 'ArrowDown') {
            event.preventDefault();
            openResults();
            activateOption(activeIndex + 1);
        } else if (event.key === 'ArrowUp') {
            event.preventDefault();
            openResults();
            activateOption(activeIndex <= 0 ? visibleOptions.length - 1 : activeIndex - 1);
        } else if (event.key === 'Enter' && activeIndex >= 0) {
            event.preventDefault();
            selectOption(visibleOptions[activeIndex]);
        } else if (event.key === 'Escape') {
            closeResults();
        }
    });
    options.forEach((option) => option.addEventListener('click', () => selectOption(option)));
    document.addEventListener('pointerdown', (event) => {
        if (!search.contains(event.target)) {
            closeResults();
        }
    });
    form.addEventListener('submit', (event) => {
        syncProperty();

        if (propertyId.value === '') {
            event.preventDefault();
            input.reportValidity();
        }
    });

    if (input.value !== '') {
        syncProperty();
    }
});
