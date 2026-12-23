// Everything is shown in the business's time zone, whatever the device is set to.

const cache = new Map();
function formatter(timeZone, options) {
    const key = timeZone + JSON.stringify(options);
    if (!cache.has(key)) cache.set(key, new Intl.DateTimeFormat('en-AU', { timeZone, ...options }));
    return cache.get(key);
}

/** For whole days such as "2026-12-23", which must not shift with a time zone. */
export const day = (isoDay, options = { day: 'numeric', month: 'short' }) =>
    formatter('UTC', options).format(new Date(`${isoDay}T00:00:00Z`));

export const time = (iso, timeZone) =>
    formatter(timeZone, { hour: 'numeric', minute: '2-digit' }).format(new Date(iso));

export const dayOf = (iso, timeZone) => {
    const parts = Object.fromEntries(
        formatter(timeZone, { year: 'numeric', month: '2-digit', day: '2-digit' })
            .formatToParts(new Date(iso)).map((part) => [part.type, part.value]),
    );
    return `${parts.year}-${parts.month}-${parts.day}`;
};

/** The value a datetime-local input wants, on the business's clock. */
export const localInput = (iso, timeZone) => {
    if (!iso) return '';
    const clock = formatter(timeZone, { hour: '2-digit', minute: '2-digit', hourCycle: 'h23' }).format(new Date(iso));
    return `${dayOf(iso, timeZone)}T${clock}`;
};

export const addDays = (isoDay, days) => {
    const date = new Date(`${isoDay}T00:00:00Z`);
    date.setUTCDate(date.getUTCDate() + days);
    return date.toISOString().slice(0, 10);
};

export const daysBetween = (from, to) =>
    Math.round((new Date(`${to}T00:00:00Z`) - new Date(`${from}T00:00:00Z`)) / 86_400_000);

export function untilText(validUntil, today) {
    const left = daysBetween(today, validUntil);
    if (left < 0) return `Ran out ${day(validUntil)}`;
    if (left === 0) return 'Last day today';
    if (left === 1) return 'Ends tomorrow';
    return left <= 7 ? `${left} days left` : `Good until ${day(validUntil)}`;
}

export function agoText(iso) {
    const hours = Math.floor((Date.now() - new Date(iso)) / 3_600_000);
    if (hours < 1) return 'Just now';
    if (hours < 24) return `${hours} h ago`;
    const days = Math.floor(hours / 24);
    return days === 1 ? 'Yesterday' : `${days} days ago`;
}
