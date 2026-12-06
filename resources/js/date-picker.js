const displayDate = new Intl.DateTimeFormat('id-ID', {
    dateStyle: 'long',
    timeZone: 'UTC',
});
const accessibleDate = new Intl.DateTimeFormat('id-ID', {
    dateStyle: 'full',
    timeZone: 'UTC',
});
const displayMonth = new Intl.DateTimeFormat('id-ID', {
    month: 'long',
    year: 'numeric',
    timeZone: 'UTC',
});
const weekDates = new Intl.DateTimeFormat('id-ID', {
    day: 'numeric', month: 'short', year: 'numeric', timeZone: 'UTC',
});
const jakartaDate = new Intl.DateTimeFormat('en-CA', {
    year: 'numeric',
    month: '2-digit',
    day: '2-digit',
    timeZone: 'Asia/Jakarta',
});

function isoDate(date) {
    return date.toISOString().slice(0, 10);
}

function readDate(value) {
    if (!/^\d{4}-\d{2}-\d{2}$/.test(value)) return null;
    const date = new Date(value + 'T00:00:00Z');
    return Number.isNaN(date.getTime()) || isoDate(date) !== value ? null : date;
}

function todayInJakarta() {
    const parts = Object.fromEntries(jakartaDate.formatToParts(new Date()).map(({ type, value }) => [type, value]));
    return readDate(parts.year + '-' + parts.month + '-' + parts.day);
}

function addDays(date, days) {
    const result = new Date(date);
    result.setUTCDate(date.getUTCDate() + days);
    return result;
}

function changeMonth(date, year, month) {
    const result = new Date(date);
    result.setUTCFullYear(year, month, 1);
    const lastDay = new Date(result);
    lastDay.setUTCMonth(result.getUTCMonth() + 1, 0);
    result.setUTCDate(Math.min(date.getUTCDate(), lastDay.getUTCDate()));
    return result;
}

function mondayOffset(date) {
    return (date.getUTCDay() + 6) % 7;
}

function startOfWeek(date) {
    return addDays(date, -mondayOffset(date));
}

function weekLabel(monday) {
    return weekDates.formatRange(monday, addDays(monday, 6));
}

function supported(date) {
    return date.getUTCFullYear() >= 1 && date.getUTCFullYear() <= 9999;
}

function syncField(field) {
    const input = field.querySelector('[data-date-input]');
    const trigger = field.querySelector('[data-date-trigger]');
    const message = field.querySelector('[data-date-error]');
    const date = readDate(input.value);
    const label = field.dataset.label;
    const displayValue = date ? displayDate.format(date) : 'Pilih tanggal';
    const jump = field.hasAttribute('data-date-submit');

    let visibleLabel = jump ? label : displayValue;
    if (field.hasAttribute('data-week-picker') && date) {
        visibleLabel = weekLabel(startOfWeek(date));
    }
    trigger.querySelector('[data-date-value]').textContent = visibleLabel;
    trigger.setAttribute('aria-label', visibleLabel === label ? label : label + ', ' + visibleLabel);
    trigger.toggleAttribute('data-empty', !date);
    trigger.removeAttribute('aria-invalid');
    message.hidden = true;
}

export function initializeDatePicker() {
    const dialog = document.getElementById('date-picker-dialog');
    if (typeof dialog?.showModal !== 'function') return;

    const grid = dialog.querySelector('[data-date-grid]');
    const weeks = dialog.querySelector('[data-week-options]');
    const todayButton = dialog.querySelector('[data-date-today]');
    const monthInput = dialog.querySelector('[data-date-month]');
    const yearInput = dialog.querySelector('[data-date-year]');
    const previous = dialog.querySelector('[data-date-prev]');
    const next = dialog.querySelector('[data-date-next]');
    const clear = dialog.querySelector('[data-date-clear]');
    const caption = dialog.querySelector('[data-date-caption]');
    let activeField;
    let cursor;
    let today;

    function positionDialog() {
        dialog.style.removeProperty('--date-top');
        dialog.style.removeProperty('--date-left');
        dialog.removeAttribute('data-anchored');
        if (!activeField || window.innerWidth < 640) return;

        const trigger = activeField.querySelector('[data-date-trigger]');
        const { top, bottom, left } = trigger.getBoundingClientRect();
        const { width, height } = dialog.getBoundingClientRect();
        const gap = 8;
        const inset = 12;
        const below = bottom + gap;
        const above = top - height - gap;
        const fitsBelow = below + height < window.innerHeight - inset;
        if (!fitsBelow && above < inset) return;

        dialog.style.setProperty('--date-top', (fitsBelow ? below : above) + 'px');
        dialog.style.setProperty('--date-left', Math.max(inset, Math.min(left, document.documentElement.clientWidth - width - inset)) + 'px');
        dialog.setAttribute('data-anchored', '');
    }

    function render() {
        const input = activeField.querySelector('[data-date-input]');
        const selected = input.value;
        const dayNow = isoDate(today);
        const focused = isoDate(cursor);
        const year = cursor.getUTCFullYear();
        const month = cursor.getUTCMonth();
        monthInput.value = month;
        yearInput.value = year;
        previous.disabled = !supported(changeMonth(cursor, year, month - 1));
        next.disabled = !supported(changeMonth(cursor, year, month + 1));

        const heading = displayMonth.format(cursor);
        if (caption.textContent !== heading) caption.textContent = heading;

        const first = new Date(cursor);
        first.setUTCDate(1);
        let date = addDays(first, -mondayOffset(first));
        todayButton.closest('footer').hidden = false;
        if (activeField.hasAttribute('data-week-picker')) {
            const options = document.createDocumentFragment();
            const currentWeek = isoDate(startOfWeek(today));
            const last = changeMonth(first, year, month + 1);
            while (date < last) {
                const value = isoDate(date);
                const item = document.createElement('li');
                const button = document.createElement('button');
                button.type = 'button';
                button.dataset.week = value;
                button.textContent = weekLabel(date);
                button.setAttribute('aria-pressed', String(value === selected));
                if (value === currentWeek) {
                    todayButton.closest('footer').hidden = true;
                    const tag = document.createElement('span');
                    tag.textContent = 'Pekan ini';
                    button.append(tag);
                }
                item.append(button);
                options.append(item);
                date = addDays(date, 7);
            }
            weeks.replaceChildren(options);
            return;
        }
        const rows = document.createDocumentFragment();
        for (let week = 0; week < 6; week++) {
            const row = document.createElement('tr');
            for (let weekday = 0; weekday < 7; weekday++, date = addDays(date, 1)) {
                const cell = row.insertCell();
                if (!supported(date)) continue;

                const value = isoDate(date);
                const button = document.createElement('button');
                button.type = 'button';
                button.className = 'date-grid-day';
                button.dataset.day = value;
                button.tabIndex = value === focused ? 0 : -1;
                button.textContent = date.getUTCDate();
                button.setAttribute('aria-label', accessibleDate.format(date));
                button.toggleAttribute('data-other-month', date.getUTCMonth() !== month);
                if (value === dayNow) button.setAttribute('aria-current', 'date');
                cell.setAttribute('aria-selected', String(value === selected));
                cell.append(button);
            }
            rows.append(row);
        }
        grid.replaceChildren(rows);
    }

    function focusDay() {
        const target = weeks.hidden ? grid.querySelector('[tabindex="0"]')
            : weeks.querySelector('[aria-pressed=true]') ?? weeks.querySelector('button');
        target?.focus({ preventScroll: true });
    }

    function open(field) {
        const input = field.querySelector('[data-date-input]');
        activeField = field;
        today = todayInJakarta();
        const selected = readDate(input.value);
        cursor = selected && supported(selected) ? selected : today;
        clear.hidden = input.required || !input.value;
        const isWeek = field.hasAttribute('data-week-picker');
        grid.closest('table').hidden = isWeek;
        weeks.hidden = !isWeek;
        todayButton.textContent = isWeek ? 'Pekan ini' : 'Hari ini';
        dialog.querySelector('#date-picker-title').textContent = field.dataset.label;
        render();
        dialog.showModal();
        positionDialog();
        focusDay();
    }

    function choose(value) {
        const field = activeField;
        const input = field.querySelector('[data-date-input]');
        input.value = value;
        input.dispatchEvent(new Event('input', { bubbles: true }));
        input.dispatchEvent(new Event('change', { bubbles: true }));
        syncField(field);
        dialog.close();
        if (field.hasAttribute('data-date-submit')) input.form.requestSubmit();
    }

    document.querySelectorAll('[data-date-field]').forEach((field) => {
        const input = field.querySelector('[data-date-input]');
        const trigger = field.querySelector('[data-date-trigger]');
        const label = field.querySelector('[data-date-label]');
        if (label) label.htmlFor = trigger.id;
        input.hidden = true;
        trigger.hidden = false;
        if (field.hasAttribute('data-date-submit')) {
            const fallback = input.form.querySelector('[data-date-fallback]');
            if (fallback) fallback.hidden = true;
        }
        trigger.addEventListener('click', () => open(field));
        input.addEventListener('change', () => syncField(field));
        input.addEventListener('invalid', (event) => {
            event.preventDefault();
            const message = field.querySelector('[data-date-error]');
            message.textContent = 'Pilih tanggal yang valid.';
            message.hidden = false;
            trigger.setAttribute('aria-invalid', 'true');
            if (input.form.querySelector(':invalid') === input) trigger.focus();
        });
        syncField(field);
    });

    document.addEventListener('reset', (event) => {
        requestAnimationFrame(() => event.target.querySelectorAll('[data-date-field]').forEach(syncField));
    });
    window.addEventListener('resize', () => {
        if (dialog.open) positionDialog();
    });

    dialog.querySelector('[data-date-close]').addEventListener('click', () => dialog.close());
    todayButton.addEventListener('click', () => choose(isoDate(weeks.hidden ? today : startOfWeek(today))));
    weeks.addEventListener('click', (event) => {
        const option = event.target.closest('[data-week]');
        if (option) choose(option.dataset.week);
    });
    weeks.addEventListener('keydown', (event) => {
        const option = event.target.closest('[data-week]');
        if (!option || !['ArrowUp', 'ArrowDown'].includes(event.key)) return;
        event.preventDefault();
        const item = event.key === 'ArrowUp' ? option.parentElement.previousElementSibling : option.parentElement.nextElementSibling;
        item?.querySelector('button').focus();
    });
    clear.addEventListener('click', () => choose(''));
    dialog.addEventListener('close', () => {
        if (dialog.open) return;
        activeField?.querySelector('[data-date-trigger]').focus({ preventScroll: true });
        activeField = null;
    });
    dialog.addEventListener('click', (event) => {
        if (event.target !== dialog) return;
        const bounds = dialog.getBoundingClientRect();
        if (event.clientX < bounds.left || event.clientX > bounds.right || event.clientY < bounds.top || event.clientY > bounds.bottom) {
            dialog.close();
        }
    });

    function moveMonth(step) {
        cursor = changeMonth(cursor, cursor.getUTCFullYear(), cursor.getUTCMonth() + step);
        render();
    }

    function jumpToMonth() {
        const year = yearInput.valueAsNumber;
        if (!Number.isInteger(year) || year < 1 || year > 9999) {
            yearInput.value = cursor.getUTCFullYear();
            return;
        }
        cursor = changeMonth(cursor, year, Number(monthInput.value));
        render();
    }

    previous.addEventListener('click', () => moveMonth(-1));
    next.addEventListener('click', () => moveMonth(1));
    monthInput.addEventListener('change', jumpToMonth);
    yearInput.addEventListener('change', jumpToMonth);
    yearInput.addEventListener('keydown', (event) => {
        if (event.key === 'Enter') {
            event.preventDefault();
            jumpToMonth();
            focusDay();
        }
    });

    grid.addEventListener('click', (event) => {
        const day = event.target.closest('[data-day]');
        if (day) choose(day.dataset.day);
    });
    grid.addEventListener('keydown', (event) => {
        if (!event.target.matches('[data-day]')) return;
        const date = readDate(event.target.dataset.day);
        const keyboardMonth = event.shiftKey ? 12 : 1;
        const destination = {
            ArrowLeft: () => addDays(date, -1),
            ArrowRight: () => addDays(date, 1),
            ArrowUp: () => addDays(date, -7),
            ArrowDown: () => addDays(date, 7),
            Home: () => addDays(date, -mondayOffset(date)),
            End: () => addDays(date, 6 - mondayOffset(date)),
            PageUp: () => changeMonth(date, date.getUTCFullYear(), date.getUTCMonth() - keyboardMonth),
            PageDown: () => changeMonth(date, date.getUTCFullYear(), date.getUTCMonth() + keyboardMonth),
        }[event.key]?.();
        if (!destination) return;

        event.preventDefault();
        if (supported(destination)) {
            cursor = destination;
            render();
            focusDay();
        }
    });
}
