// The same sums as app/Support/QuoteTotals.php, in whole cents, so the preview
// always matches what the server saves.

const roundedDivide = (amount, by) => Math.floor((amount + Math.floor(by / 2)) / by);

export const lineCents = (quantityHundredths, unitPriceCents) =>
    roundedDivide(quantityHundredths * unitPriceCents, 100);

export function quoteTotals(lines, gstBasisPoints) {
    const subtotal = lines
        .filter((line) => line.is_selected)
        .reduce((sum, line) => sum + lineCents(line.quantity_hundredths, line.unit_price_cents), 0);
    const gst = roundedDivide(subtotal * gstBasisPoints, 10_000);

    return { subtotal, gst, total: subtotal + gst };
}

const exact = new Intl.NumberFormat('en-AU', { style: 'currency', currency: 'AUD' });
const whole = new Intl.NumberFormat('en-AU', { style: 'currency', currency: 'AUD', maximumFractionDigits: 0 });

export const money = (cents) => exact.format(cents / 100);
export const roughMoney = (cents) => whole.format(cents / 100);

/** "1,250.5" → 125050. Returns null when it isn't a plain amount with up to two decimals. */
export function toHundredths(text) {
    const match = /^\s*\$?\s*(\d[\d,]*)?(?:\.(\d{0,2}))?\s*$/.exec(String(text));
    if (!match || (match[1] === undefined && !match[2])) return null;

    return Number((match[1] ?? '0').replaceAll(',', '')) * 100 + Number((match[2] ?? '').padEnd(2, '0'));
}

export const fromHundredths = (value) => String(value / 100);
