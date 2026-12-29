document.addEventListener('DOMContentLoaded', () => {
    const form = document.querySelector('[data-calendar-quote]');
    const output = document.querySelector('[data-calendar-quote-output]');

    if (!form || !output) return;

    const formatMoney = (amount) => '৳' + new Intl.NumberFormat('en-BD', {
        minimumFractionDigits: 0,
        maximumFractionDigits: 2,
    }).format(Number(amount));

    const formatDate = (value) => new Date(value + 'T12:00:00').toLocaleDateString(undefined, {
        month: 'short',
        day: 'numeric',
        year: 'numeric',
    });

    const renderQuote = (quote) => {
        output.replaceChildren();

        const availability = document.createElement('p');
        availability.className = quote.available ? 'quote-availability is-open' : 'quote-availability is-closed';
        if (quote.available) {
            availability.textContent = quote.nights + (quote.nights === 1 ? ' night available' : ' nights available');
        } else if (quote.unavailable_dates && quote.unavailable_dates.length > 0) {
            availability.textContent = 'Some nights are unavailable';
        } else if (!quote.meets_minimum_stay && quote.minimum_stay_message) {
            availability.textContent = quote.minimum_stay_message;
        } else {
            availability.textContent = 'These dates cannot be booked';
        }
        output.append(availability);

        if (!quote.available) {
            if (quote.unavailable_dates && quote.unavailable_dates.length > 0) {
                const unavailable = document.createElement('p');
                unavailable.className = 'quote-unavailable-dates';
                unavailable.textContent = 'Unavailable: ' + quote.unavailable_dates.map(formatDate).join(', ');
                output.append(unavailable);
            }
            if (!quote.meets_minimum_stay && quote.minimum_stay_message && quote.unavailable_dates && quote.unavailable_dates.length > 0) {
                const minStayNote = document.createElement('p');
                minStayNote.className = 'quote-unavailable-dates';
                minStayNote.textContent = quote.minimum_stay_message;
                output.append(minStayNote);
            }
        } else {
            const total = document.createElement('div');
            total.className = 'quote-total';
            const totalLabel = document.createElement('span');
            totalLabel.textContent = 'Nightly subtotal';
            const totalAmount = document.createElement('strong');
            totalAmount.textContent = formatMoney(quote.nightly_subtotal);
            total.append(totalLabel, totalAmount);
            output.append(total);
        }

        const list = document.createElement('ul');
        list.className = 'quote-breakdown';
        quote.breakdown.forEach((night) => {
            const row = document.createElement('li');
            const date = document.createElement('span');
            date.textContent = formatDate(night.date);
            const rate = document.createElement('strong');
            rate.textContent = formatMoney(night.nightly_rate);
            const source = document.createElement('small');
            source.textContent = night.rate_source;
            row.append(date, rate, source);
            list.append(row);
        });
        output.append(list);

        const note = document.createElement('small');
        note.className = 'quote-price-note';
        note.textContent = quote.price_note;
        output.append(note);
    };

    form.addEventListener('submit', async (event) => {
        event.preventDefault();
        output.textContent = 'Checking the latest calendar…';

        const url = new URL(form.dataset.quoteUrl, window.location.href);
        new FormData(form).forEach((value, key) => url.searchParams.set(key, value));

        try {
            const response = await fetch(url, { headers: { Accept: 'application/json' } });
            const data = await response.json();

            if (!response.ok) {
                throw new Error(data.message || 'Enter a valid check-in and check-out date.');
            }

            renderQuote(data);
        } catch (error) {
            output.textContent = error.message || 'Could not check these dates. Try again.';
        }
    });
});
