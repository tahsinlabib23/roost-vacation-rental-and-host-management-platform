(() => {
    const form = document.querySelector('[data-identity-form]');
    if (!form) return;
    const type = form.querySelector('[data-document-type]');
    const back = form.querySelector('[data-back-input]');
    const required = form.querySelector('[data-back-required]');
    const help = form.querySelector('[data-back-help]');
    const frontLabel = form.querySelector('[data-front-label]');
    const update = () => {
        const needsBack = type.value === 'national_id';
        back.required = needsBack;
        back.disabled = !needsBack;
        required.hidden = !needsBack;
        if (!needsBack) back.value = '';
        help.textContent = needsBack ? 'Upload the back of your National ID.' : 'Not needed for a Passport.';
        frontLabel.textContent = needsBack ? 'National ID front image *' : 'Passport photo page *';
    };
    type.addEventListener('change', update);
    update();
})();
