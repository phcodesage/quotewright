import { describe, expect, it } from 'vitest';
import cases from '../../../tests/fixtures/quote-totals.json';
import { lineCents, quoteTotals, toHundredths } from './money';

describe('quote totals', () => {
    // tests/Unit/QuoteTotalsTest.php runs the same file through the PHP version.
    it.each(cases)('$name', ({ lines, gst_basis_points, expected }) => {
        expect(quoteTotals(lines, gst_basis_points)).toEqual(expected);
    });

    it('rounds half a cent up', () => {
        expect(lineCents(50, 1)).toBe(1);
        expect(lineCents(49, 1)).toBe(0);
    });
});

describe('typed amounts', () => {
    it.each([['12', 1200], ['12.5', 1250], ['$1,250.05', 125005], ['.5', 50], ['0', 0], ['19.99', 1999]])(
        'reads %s', (text, value) => expect(toHundredths(text)).toBe(value),
    );

    it.each(['', '.', 'abc', '1.234', '-5', '1e3'])('turns away "%s"', (text) => {
        expect(toHundredths(text)).toBeNull();
    });
});
