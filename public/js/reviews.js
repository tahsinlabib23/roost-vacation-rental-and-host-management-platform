document.querySelectorAll('[data-review-text]').forEach((input) => {
    const count = input.closest('.review-section').querySelector('[data-review-count]');
    const update = () => { count.textContent = Array.from(input.value).length; };
    input.addEventListener('input', update);
    update();
});

document.querySelectorAll('[data-review-form]').forEach((form) => {
    form.addEventListener('submit', () => {
        const button = form.querySelector('[data-review-submit]');
        button.disabled = true;
        button.textContent = 'Publishing…';
    });
});

window.addEventListener('pageshow', () => {
    document.querySelectorAll('[data-review-submit]').forEach((button) => {
        button.disabled = false;
        button.textContent = button.form.querySelector('[name="host_rating"]') ? 'Submit reviews' : 'Submit review';
    });
});
