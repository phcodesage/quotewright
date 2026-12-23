<?php

namespace App\Support;

/**
 * Adds up a quote in whole cents.
 *
 * Each line is rounded once, GST is worked out once on the subtotal, and
 * resources/js/lib/money.js does exactly the same sums for the live preview.
 */
final readonly class QuoteTotals
{
    private function __construct(
        public int $subtotalCents,
        public int $gstCents,
        public int $totalCents,
    ) {}

    /** @param iterable<array{quantity_hundredths:int, unit_price_cents:int, is_selected:bool}> $lines */
    public static function of(iterable $lines, int $gstBasisPoints): self
    {
        $subtotal = 0;

        foreach ($lines as $line) {
            if ($line['is_selected']) {
                $subtotal += self::lineCents($line['quantity_hundredths'], $line['unit_price_cents']);
            }
        }

        $gst = self::roundedDivide($subtotal * $gstBasisPoints, 10_000);

        return new self($subtotal, $gst, $subtotal + $gst);
    }

    public static function lineCents(int $quantityHundredths, int $unitPriceCents): int
    {
        return self::roundedDivide($quantityHundredths * $unitPriceCents, 100);
    }

    /** Half rounds up. Only used for amounts of zero or more. */
    private static function roundedDivide(int $amount, int $by): int
    {
        return intdiv($amount + intdiv($by, 2), $by);
    }
}
