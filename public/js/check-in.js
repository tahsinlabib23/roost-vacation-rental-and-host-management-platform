document.addEventListener('DOMContentLoaded', () => {
    document.querySelectorAll('form[data-confirm]').forEach((form) => {
        form.addEventListener('submit', (event) => {
            if (!window.confirm(form.dataset.confirm)) event.preventDefault();
        });
    });

    const copy = document.querySelector('[data-copy-code]');
    const code = document.querySelector('[data-code]');

    // Browsers only allow copying on https or localhost, so the button stays hidden elsewhere.
    if (copy && code && navigator.clipboard) {
        copy.hidden = false;
        copy.addEventListener('click', async () => {
            try {
                await navigator.clipboard.writeText(code.textContent.trim());
                copy.textContent = 'Copied';
            } catch {
                copy.textContent = 'Copy failed';
            }
            setTimeout(() => { copy.textContent = 'Copy code'; }, 2000);
        });
    }

    const print = document.querySelector('[data-print]');

    if (print) {
        print.hidden = false;
        print.addEventListener('click', () => window.print());
    }
});
