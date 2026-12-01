document.addEventListener('DOMContentLoaded', () => {
    const search = document.querySelector('[data-property-search]');

    if (!search) {
        return;
    }

    const form = search.closest('form');
    const input = search.querySelector('[data-property-search-input]');
    const propertyId = search.querySelector('[data-property-id]');
    const options = [...search.querySelectorAll('datalist option')];
    const propertiesByLabel = new Map(
        options.map((option) => [option.value.trim().toLocaleLowerCase(), option.dataset.propertyId]),
    );

    const syncProperty = () => {
        const selectedId = propertiesByLabel.get(input.value.trim().toLocaleLowerCase()) || '';
        propertyId.value = selectedId;
        input.setCustomValidity(selectedId ? '' : 'Choose a property from the suggestions.');
    };

    input.addEventListener('input', syncProperty);
    input.addEventListener('change', syncProperty);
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
