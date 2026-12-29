// Live price breakdown for the booking form. The server calculates every amount.
document.addEventListener('DOMContentLoaded', () => {
    const form = document.querySelector('[data-booking-form]');

    if (!form) return;

    const find = (name) => form.querySelector(`[data-${name}]`);
    const { check_in: checkIn, check_out: checkOut, guest_count: guests, coupon_code: coupon } = form.elements;
    const message = find('quote-message');
    const empty = find('quote-empty');
    const help = find('quote-help');
    const price = find('quote-price');
    const discountRow = find('quote-discount-row');
    const submit = find('booking-submit');
    const money = (amount) => `৳${Number(amount).toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 })}`;
    let pending = null;
    let timer = null;

    const showMessage = (text, isProblem = false) => {
        message.textContent = text;
        message.hidden = text === '';
        message.classList.toggle('is-problem', isProblem);
        if (empty) {
            empty.hidden = text === '';
            empty.classList.toggle('is-problem', isProblem);
        }
        if (help) help.hidden = isProblem || Boolean(checkIn.value && checkOut.value);
    };

    const showPrice = (quote) => {
        const enteredCode = coupon.value.trim().toUpperCase();

        find('quote-nights').textContent = `${quote.nights} ${quote.nights === 1 ? 'night' : 'nights'}`;
        find('quote-subtotal').textContent = money(quote.subtotal);
        find('quote-total').textContent = money(quote.total);
        find('quote-discount-label').textContent = quote.promotion_name || '';
        find('quote-discount').textContent = `−${money(quote.discount_amount)}`;
        discountRow.hidden = !quote.promotion_name;
        price.hidden = false;

        if (!quote.available) {
            if (quote.unavailable_dates && quote.unavailable_dates.length > 0) {
                showMessage(`Not available on: ${quote.unavailable_dates.join(', ')}.`, true);
            } else if (quote.meets_minimum_stay === false && quote.minimum_stay_message) {
                showMessage(quote.minimum_stay_message, true);
            } else {
                showMessage('These dates are not available.', true);
            }
        } else if (enteredCode && !quote.promotion_name) {
            showMessage(quote.explanation, true);
        } else if (enteredCode && quote.promotion_code !== enteredCode) {
            showMessage(`${quote.promotion_name} was applied instead of ${enteredCode}.`);
        } else {
            showMessage('');
        }
    };

    const updateQuote = async () => {
        pending?.abort();

        if (!checkIn.value || !checkOut.value) {
            price.hidden = true;
            showMessage('Choose your dates to see the price.');
            return;
        }

        const request = new AbortController();
        pending = request;
        const query = new URLSearchParams({
            check_in: checkIn.value,
            check_out: checkOut.value,
            guest_count: guests.value,
            coupon_code: coupon.value,
        });

        try {
            const response = await fetch(`${form.dataset.quoteUrl}?${query}`, {
                headers: { Accept: 'application/json' },
                signal: request.signal,
            });
            const body = await response.json();

            if (request.signal.aborted) return;

            if (response.ok) {
                showPrice(body);
            } else {
                price.hidden = true;
                showMessage(Object.values(body.errors || {})[0]?.[0] || 'The price could not be loaded.', true);
            }
        } catch (error) {
            if (error.name === 'AbortError') return;
            price.hidden = true;
            showMessage('The price could not be loaded. Please try again.', true);
        }
    };

    checkIn.addEventListener('change', () => {
        if (!checkIn.value) return;

        const nextDay = new Date(`${checkIn.value}T00:00:00Z`);
        nextDay.setUTCDate(nextDay.getUTCDate() + 1);
        checkOut.min = nextDay.toISOString().slice(0, 10);
    });

    [checkIn, checkOut, guests, coupon].forEach((field) => {
        field.addEventListener('input', () => {
            clearTimeout(timer);
            timer = setTimeout(updateQuote, 350);
        });
    });

    form.addEventListener('submit', () => {
        submit.disabled = true;
    });
    window.addEventListener('pageshow', () => {
        submit.disabled = false;
    });

    updateQuote();
});
