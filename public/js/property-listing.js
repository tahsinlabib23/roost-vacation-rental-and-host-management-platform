document.addEventListener('DOMContentLoaded', () => {
    const form = document.querySelector('[data-listing-wizard]');

    if (!form) return;

    const panels = [...form.querySelectorAll('[data-wizard-panel]')];
    const steps = [...form.querySelectorAll('[data-wizard-nav]')];
    const roomList = form.querySelector('[data-room-list]');
    const roomTemplate = form.querySelector('[data-room-template]');
    const bedTemplate = form.querySelector('[data-bed-template]');
    const photoInput = form.querySelector('[data-photo-input]');
    const photoPreview = form.querySelector('[data-photo-preview]');
    const photoCountNote = form.querySelector('[data-photo-count-note]');
    const maximumPhotos = Number(form.dataset.maxPhotos || 10);
    let currentStep = 0;
    const roomIndexes = [...form.querySelectorAll('[data-room-card]')].map((card) => {
        const fieldName = card.querySelector('[name^="rooms["]')?.name || '';
        const match = fieldName.match(/^rooms\[(\d+)\]/);
        return match ? Number(match[1]) : -1;
    });
    let nextRoomIndex = Math.max(-1, ...roomIndexes) + 1;

    const showStep = (stepIndex, moveFocus = false) => {
        currentStep = Math.max(0, Math.min(stepIndex, panels.length - 1));

        panels.forEach((panel, index) => {
            panel.hidden = index !== currentStep;
        });

        steps.forEach((step, index) => {
            if (index === currentStep) {
                step.classList.add('is-current');
                step.setAttribute('aria-current', 'step');
            } else {
                step.classList.remove('is-current');
                step.removeAttribute('aria-current');
            }
        });

        if (moveFocus) {
            panels[currentStep]?.querySelector('h2')?.setAttribute('tabindex', '-1');
            panels[currentStep]?.querySelector('h2')?.focus();
        }
    };

    const firstInvalid = (panel) => [...panel.querySelectorAll('input, select, textarea')]
        .find((field) => field.required && !field.checkValidity());

    const replaceTemplateIndex = (template, roomIndex, bedIndex = 0) => {
        const markup = template.innerHTML
            .replaceAll('__ROOM__', String(roomIndex))
            .replaceAll('__BED__', String(bedIndex));
        const fragment = document.createRange().createContextualFragment(markup);
        return fragment;
    };

    form.dataset.enhanced = 'true';
    panels.forEach((panel) => { panel.hidden = true; });
    showStep(Number(form.dataset.errorStep || 0));

    steps.forEach((step) => {
        step.addEventListener('click', () => showStep(Number(step.dataset.wizardNav), true));
    });

    form.querySelectorAll('[data-wizard-next]').forEach((button) => {
        button.addEventListener('click', () => {
            const invalid = firstInvalid(panels[currentStep]);

            if (invalid) {
                invalid.reportValidity();
                return;
            }

            showStep(Number(button.dataset.wizardNext), true);
        });
    });

    form.querySelectorAll('[data-wizard-back]').forEach((button) => {
        button.addEventListener('click', () => showStep(Number(button.dataset.wizardBack), true));
    });

    form.querySelector('[data-add-room]')?.addEventListener('click', () => {
        if (roomList.children.length >= 20) return;

        const roomIndex = nextRoomIndex++;
        const fragment = replaceTemplateIndex(roomTemplate, roomIndex);
        roomList.append(fragment);
        roomList.lastElementChild?.querySelector('input')?.focus();
        updateRoomLabels();
    });

    roomList?.addEventListener('click', (event) => {
        const target = event.target;
        const roomCard = target.closest('[data-room-card]');

        if (!roomCard) return;

        if (target.closest('[data-remove-room]')) {
            roomCard.remove();
            updateRoomLabels();
            return;
        }

        if (target.closest('[data-add-bed]')) {
            const bedList = roomCard.querySelector('[data-bed-list]');
            const bedIndex = Number(roomCard.dataset.nextBedIndex || bedList.children.length);

            if (bedList.children.length >= 10) {
                return;
            }

            roomCard.dataset.nextBedIndex = String(bedIndex + 1);
            bedList.append(replaceTemplateIndex(bedTemplate, roomCard.querySelector('[name^="rooms["]')?.name.match(/^rooms\[(\d+)\]/)?.[1] || 0, bedIndex));
            bedList.lastElementChild?.querySelector('select')?.focus();
            return;
        }

        if (target.closest('[data-remove-bed]')) {
            const bedList = roomCard.querySelector('[data-bed-list]');

            if (bedList.children.length > 1) {
                target.closest('[data-bed-row]')?.remove();
            } else {
                const row = target.closest('[data-bed-row]');
                const select = row?.querySelector('select');
                const quantity = row?.querySelector('input');
                if (select) select.selectedIndex = 0;
                if (quantity) quantity.value = '';
            }
        }
    });

    const updateRoomLabels = () => {
        roomList?.querySelectorAll('[data-room-card]').forEach((card, index) => {
            const label = card.querySelector('.listing-room-kicker');
            if (label) label.textContent = `Space ${index + 1}`;
        });
    };

    const updateReview = () => {
        const title = form.querySelector('.listing-review-card [data-review-title]');
        const location = form.querySelector('.listing-review-card [data-review-location]');
        const rate = form.querySelector('.listing-review-card [data-review-rate]');
        const capacity = form.querySelector('.listing-review-card [data-review-capacity]');
        const titleInput = form.querySelector('[name="title"]');
        const locationInput = form.querySelector('[name="location"]');
        const rateInput = form.querySelector('[name="nightly_rate"]');
        const capacityInput = form.querySelector('[name="guest_capacity"]');

        if (title && titleInput) title.textContent = titleInput.value.trim() || 'Your property title';
        if (location && locationInput) location.textContent = locationInput.value.trim() || 'Location will appear here';
        if (rate && rateInput) rate.textContent = rateInput.value || '0';
        if (capacity && capacityInput) capacity.textContent = capacityInput.value || '0';
    };

    form.addEventListener('input', updateReview);
    form.addEventListener('change', updateReview);

    const geoPreset = form.querySelector('[data-geo-preset]');
    const latitudeInput = form.querySelector('#listing-latitude');
    const longitudeInput = form.querySelector('#listing-longitude');

    geoPreset?.addEventListener('change', () => {
        const option = geoPreset.selectedOptions[0];
        if (!option || !option.dataset.lat || !option.dataset.lng) return;
        if (latitudeInput) latitudeInput.value = option.dataset.lat;
        if (longitudeInput) longitudeInput.value = option.dataset.lng;
    });

    const updatePhotoCount = () => {
        const existingPhotos = [...form.querySelectorAll('.listing-existing-photo')]
            .filter((photo) => !photo.querySelector('input[type="checkbox"]')?.checked).length;
        const legacyCover = form.querySelector('.listing-legacy-cover') ? 1 : 0;
        const total = existingPhotos + legacyCover + (photoInput?.files.length || 0);
        photoCountNote.textContent = total > maximumPhotos
            ? `You have ${total} photos selected. Keep the gallery to ${maximumPhotos} photos.`
            : `${total} of ${maximumPhotos} photos in this gallery.`;
        photoCountNote.classList.toggle('has-error', total > maximumPhotos);
    };

    photoInput?.addEventListener('change', () => {
        photoPreview.replaceChildren();

        [...photoInput.files].forEach((file, index) => {
            const card = document.createElement('div');
            card.className = 'listing-new-photo';

            const image = document.createElement('img');
            image.src = URL.createObjectURL(file);
            image.alt = '';
            image.addEventListener('load', () => URL.revokeObjectURL(image.src), { once: true });

            const fileName = document.createElement('small');
            fileName.textContent = file.name;

            const label = document.createElement('label');
            label.textContent = 'Photo description (optional)';
            const altText = document.createElement('input');
            altText.className = 'listing-input';
            altText.type = 'text';
            altText.name = `photo_alt_texts[${index}]`;
            altText.maxLength = 180;
            altText.placeholder = 'Describe what is shown';
            label.append(altText);

            card.append(image, fileName, label);
            photoPreview.append(card);
        });
        updatePhotoCount();
    });

    form.addEventListener('change', (event) => {
        if (event.target.matches('.listing-existing-photo input[type="checkbox"]')) {
            updatePhotoCount();
        }
    });

    form.addEventListener('submit', (event) => {
        const intent = event.submitter?.value;

        if (intent !== 'publish') return;

        const invalid = [...form.querySelectorAll('[data-publish-required]')]
            .find((field) => !field.value.trim());

        if (invalid) {
            event.preventDefault();
            const panelIndex = Number(invalid.closest('[data-wizard-panel]')?.dataset.wizardPanel || 0);
            showStep(panelIndex, true);
            invalid.focus();
            invalid.reportValidity();
        }
    });

    updateReview();
    updateRoomLabels();
    updatePhotoCount();

    if (form.dataset.errorStep !== '') {
        form.querySelector('[data-error-summary]')?.focus();
    }
});
