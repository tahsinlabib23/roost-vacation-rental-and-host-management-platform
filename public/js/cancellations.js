document.querySelectorAll('[data-cancellation-form]').forEach((form) => {
    const reason = form.querySelector('[name="reason"]');
    const count = form.querySelector('[data-cancellation-count]');
    const button = form.querySelector('[data-cancellation-submit]');
    const label = button.textContent;
    const update = () => { count.textContent = Array.from(reason.value).length; };
    reason.addEventListener('input', update);
    update();
    form.addEventListener('submit', () => {
        button.disabled = true;
        button.textContent = 'Confirming…';
    });
    window.addEventListener('pageshow', () => {
        button.disabled = false;
        button.textContent = label;
    });
});
