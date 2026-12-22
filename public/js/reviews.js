document.querySelectorAll('[data-review-search]').forEach((search) => {
    const input = search.querySelector('[data-review-search-input]');
    const options = search.querySelector('.review-search-options');
    const empty = search.querySelector('[data-review-no-results]');
    const close = () => {
        options.hidden = true;
        empty.hidden = true;
        input.setAttribute('aria-expanded', 'false');
    };
    const filter = () => {
        const query = input.value.trim().toLocaleLowerCase();
        let matches = 0;
        search.querySelectorAll('[data-review-option]').forEach((option) => {
            option.hidden = !option.textContent.toLocaleLowerCase().includes(query);
            if (!option.hidden) matches++;
        });
        options.hidden = false;
        input.setAttribute('aria-expanded', 'true');
        empty.hidden = matches !== 0;
    };
    input.addEventListener('focus', filter);
    input.addEventListener('click', filter);
    input.addEventListener('input', filter);
    search.addEventListener('keydown', (event) => {
        if (event.key === 'Escape') {
            event.preventDefault();
            input.focus();
            close();
        }
        if (event.key === 'ArrowDown' && event.target === input) {
            event.preventDefault();
            if (options.hidden) {
                filter();
            }
            search.querySelector('[data-review-option]:not([hidden])')?.focus();
        }
    });
    search.addEventListener('focusout', (event) => {
        if (event.relatedTarget && !search.contains(event.relatedTarget)) {
            close();
        }
    });
    document.addEventListener('pointerdown', (event) => {
        if (!search.contains(event.target)) {
            close();
        }
    });
});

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
