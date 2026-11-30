const shortDate = new Intl.DateTimeFormat('en-US', {
    weekday: 'short', month: 'short', day: 'numeric', timeZone: 'UTC',
});
const fullDate = new Intl.DateTimeFormat('en-US', { dateStyle: 'full', timeZone: 'UTC' });
const monthName = new Intl.DateTimeFormat('en-US', { month: 'short', timeZone: 'UTC' });

// Form values are calendar dates. UTC arithmetic keeps them independent of DST and local offsets.
const fromISO = (value) => new Date(value + 'T00:00:00Z');
const toISO = (date) => date.toISOString().slice(0, 10);
const dateAt = (year, month, day) => {
    const date = new Date(0);
    date.setUTCFullYear(year, month, day);
    return date;
};

export function enableDatePicker() {
    if (typeof window.HTMLDialogElement?.prototype.showModal !== 'function') return;
    document.documentElement.classList.add('date-picker-enabled');

    document.addEventListener('click', (event) => {
        const trigger = event.target.closest('.date-picker-trigger');
        if (!trigger) return;

        const input = trigger.parentElement.querySelector('input[type="date"]');
        if (input && !input.matches(':disabled, [readonly]')) openCalendar(input, trigger);
    });
}

function openCalendar(input, trigger) {
    const min = input.min || '0001-01-01';
    const max = input.max || '9999-12-31';
    const withinLimits = (value) => value >= min && value <= max;
    const today = new Date();
    const todayISO = toISO(dateAt(today.getFullYear(), today.getMonth(), today.getDate()));
    const clamp = (value) => value < min ? min : value > max ? max : value;
    let selected = input.value;
    let cursor = clamp(selected || todayISO);

    const dialog = document.createElement('dialog');
    dialog.className = 'date-picker-dialog';
    dialog.setAttribute('aria-labelledby', 'date-picker-title');
    dialog.innerHTML = `
        <header class="date-picker-header">
            <div>
                <h1 id="date-picker-title"></h1>
                <p class="date-picker-summary" aria-live="polite"></p>
            </div>
            <button type="button" data-edit aria-pressed="false" aria-label="Type date">
                <svg aria-hidden="true" width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7">
                    <path d="m4 16-1 5 5-1L21 7l-4-4L4 16Zm11-11 4 4"/>
                </svg>
            </button>
        </header>
        <form method="dialog">
            <div data-calendar>
                <div class="date-picker-navigation">
                    <select aria-label="Month"></select>
                    <input type="number" aria-label="Year" step="1">
                    <button type="button" data-previous aria-label="Previous month"><span aria-hidden="true">‹</span></button>
                    <button type="button" data-next aria-label="Next month"><span aria-hidden="true">›</span></button>
                </div>
                <div class="date-picker-grid date-picker-weekdays" aria-hidden="true">
                    <span>Su</span><span>Mo</span><span>Tu</span><span>We</span><span>Th</span><span>Fr</span><span>Sa</span>
                </div>
                <div class="date-picker-grid" data-days role="group" aria-label="Calendar days"></div>
            </div>
            <div class="date-picker-entry" hidden>
                <label for="date-picker-entry">Enter date</label>
                <input id="date-picker-entry" type="date" disabled>
            </div>
            <footer class="date-picker-actions">
                <button value="cancel" formnovalidate>Cancel</button>
                <button value="confirm" class="date-picker-confirm">OK</button>
            </footer>
        </form>`;

    const calendar = dialog.querySelector('[data-calendar]');
    const summary = dialog.querySelector('.date-picker-summary');
    const edit = dialog.querySelector('[data-edit]');
    const month = dialog.querySelector('select');
    const year = dialog.querySelector('input[type="number"]');
    const previous = dialog.querySelector('[data-previous]');
    const next = dialog.querySelector('[data-next]');
    const days = dialog.querySelector('[data-days]');
    const entry = dialog.querySelector('#date-picker-entry');
    const confirm = dialog.querySelector('[value="confirm"]');
    const label = input.labels?.[0]?.textContent.trim();
    dialog.querySelector('h1').textContent = label || 'Select date';
    entry.min = input.min;
    entry.max = input.max;
    entry.step = input.step;
    entry.required = true;

    for (let index = 0; index < 12; index++) {
        month.add(new Option(monthName.format(dateAt(2000, index, 1)), index));
    }
    year.min = min.slice(0, 4);
    year.max = max.slice(0, 4);

    function updateSelection() {
        summary.textContent = selected ? shortDate.format(fromISO(selected)) : 'Select a date';
        confirm.disabled = !selected || !withinLimits(selected);
    }

    function draw(focusDay = false) {
        const date = fromISO(cursor);
        const y = date.getUTCFullYear();
        const m = date.getUTCMonth();
        const start = dateAt(y, m, 1);
        const monthKey = cursor.slice(0, 7);
        const last = dateAt(y, m + 1, 0).getUTCDate();
        month.value = m;
        year.value = y;
        previous.disabled = monthKey <= min.slice(0, 7);
        next.disabled = monthKey >= max.slice(0, 7);
        for (const option of month.options) {
            const key = String(y).padStart(4, '0') + '-' + String(Number(option.value) + 1).padStart(2, '0');
            option.disabled = key < min.slice(0, 7) || key > max.slice(0, 7);
        }
        days.replaceChildren();
        for (let index = 0; index < start.getUTCDay(); index++) {
            days.append(document.createElement('span'));
        }
        for (let day = 1; day <= last; day++) {
            const dayDate = dateAt(y, m, day);
            const value = toISO(dayDate);
            const button = document.createElement('button');
            button.type = 'button';
            button.textContent = day;
            button.dataset.date = value;
            button.disabled = !withinLimits(value);
            button.tabIndex = value === cursor ? 0 : -1;
            button.setAttribute('aria-label', fullDate.format(dayDate));
            button.setAttribute('aria-pressed', String(value === selected));
            if (value === todayISO) button.setAttribute('aria-current', 'date');
            days.append(button);
        }
        const activeDay = days.querySelector('[tabindex="0"]:enabled');
        if (focusDay) activeDay?.focus();
        return activeDay;
    }

    function goToMonth(y, m, focusDay = false) {
        const date = fromISO(cursor);
        const day = Math.min(date.getUTCDate(), dateAt(y, m + 1, 0).getUTCDate());
        cursor = clamp(toISO(dateAt(y, m, day)));
        draw(focusDay);
    }

    for (const [control, offset] of [[previous, -1], [next, 1]]) {
        control.addEventListener('click', () => {
            goToMonth(Number(year.value), Number(month.value) + offset);
            if (control.disabled) month.focus();
        });
    }
    month.addEventListener('change', () => goToMonth(Number(year.value), Number(month.value)));
    year.addEventListener('change', () => {
        const value = Math.max(Number(year.min), Math.min(Number(year.max), Number(year.value)));
        goToMonth(Math.trunc(value), Number(month.value));
    });
    days.addEventListener('click', (event) => {
        const value = event.target.dataset.date;
        if (!value) return;
        selected = cursor = value;
        updateSelection();
        draw(true);
    });
    days.addEventListener('keydown', (event) => {
        const offset = { ArrowLeft: -1, ArrowRight: 1, ArrowUp: -7, ArrowDown: 7 }[event.key];
        if (!offset) return;
        event.preventDefault();
        const date = fromISO(event.target.dataset.date);
        date.setUTCDate(date.getUTCDate() + offset);
        const y = date.getUTCFullYear();
        if (y < 1 || y > 9999) return;
        cursor = clamp(toISO(date));
        draw(true);
    });

    edit.addEventListener('click', () => {
        const typing = entry.disabled;
        calendar.hidden = typing;
        entry.parentElement.hidden = !typing;
        entry.disabled = !typing;
        edit.setAttribute('aria-pressed', String(typing));
        if (typing) {
            entry.value = selected;
            entry.focus();
        } else {
            cursor = clamp(selected || cursor);
            draw(true);
        }
    });
    entry.addEventListener('input', () => {
        selected = entry.value;
        updateSelection();
    });
    dialog.addEventListener('close', () => {
        dialog.remove();
        if (dialog.returnValue !== 'confirm' || !selected || input.value === selected ||
            !input.isConnected || input.matches(':disabled, [readonly]') ||
            (input.min && selected < input.min) || (input.max && selected > input.max)) return;
        input.value = selected;
        input.dispatchEvent(new Event('input', { bubbles: true }));
        input.dispatchEvent(new Event('change', { bubbles: true }));
    });

    updateSelection();
    (draw() || edit).setAttribute('autofocus', '');
    document.body.append(dialog);
    // Safari does not focus buttons on pointer activation.
    trigger.focus({ preventScroll: true });
    dialog.showModal();
}
