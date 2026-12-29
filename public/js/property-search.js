document.addEventListener('DOMContentLoaded', () => {
    const form = document.querySelector('[data-property-search-form]');
    if (!form) return;

    const areaSelect = form.querySelector('[data-search-area]');
    const latInput = form.querySelector('[data-search-lat]');
    const lngInput = form.querySelector('[data-search-lng]');
    const nearMeBtn = form.querySelector('[data-near-me]');
    const statusNote = form.querySelector('[data-geo-status]');
    const checkInInput = form.elements.check_in;
    const checkOutInput = form.elements.check_out;

    const setStatus = (message) => {
        if (!statusNote) return;
        statusNote.textContent = message;
        statusNote.hidden = message === '';
    };

    areaSelect?.addEventListener('change', () => {
        const option = areaSelect.selectedOptions[0];
        if (!option || !option.value) {
            if (latInput) latInput.value = '';
            if (lngInput) lngInput.value = '';
            setStatus('');
            return;
        }
        if (option.dataset.lat && latInput) latInput.value = option.dataset.lat;
        if (option.dataset.lng && lngInput) lngInput.value = option.dataset.lng;
        setStatus(`Area set to ${option.textContent.trim()}.`);
    });

    [latInput, lngInput].forEach((input) => {
        input?.addEventListener('input', () => {
            if (areaSelect && areaSelect.value !== '') {
                areaSelect.value = '';
            }
        });
    });

    nearMeBtn?.addEventListener('click', () => {
        if (!navigator.geolocation) {
            setStatus('Your browser does not support location lookup. Choose an area preset or enter coordinates.');
            return;
        }

        nearMeBtn.disabled = true;
        setStatus('Finding your current location…');

        navigator.geolocation.getCurrentPosition(
            (position) => {
                if (areaSelect) areaSelect.value = '';
                if (latInput) latInput.value = position.coords.latitude.toFixed(6);
                if (lngInput) lngInput.value = position.coords.longitude.toFixed(6);
                setStatus('Using your current location. Click Search places to apply.');
                nearMeBtn.disabled = false;
            },
            () => {
                setStatus('Could not access your location. Allow location permission or pick an area preset.');
                nearMeBtn.disabled = false;
            },
            { enableHighAccuracy: false, timeout: 8000 }
        );
    });

    checkInInput?.addEventListener('change', () => {
        if (!checkInInput.value || !checkOutInput) return;
        const nextDay = new Date(`${checkInInput.value}T00:00:00Z`);
        nextDay.setUTCDate(nextDay.getUTCDate() + 1);
        checkOutInput.min = nextDay.toISOString().slice(0, 10);
        if (checkOutInput.value && checkOutInput.value <= checkInInput.value) {
            checkOutInput.value = checkOutInput.min;
        }
    });
});
