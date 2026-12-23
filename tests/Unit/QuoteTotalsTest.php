<?php

namespace Tests\Unit;

use App\Support\QuoteTotals;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class QuoteTotalsTest extends TestCase
{
    /** The same file runs through the JavaScript version in resources/js/lib/money.test.js. */
    public static function cases(): array
    {
        $cases = json_decode(file_get_contents(__DIR__.'/../fixtures/quote-totals.json'), true);

        return array_combine(array_column($cases, 'name'), array_map(fn ($case) => [$case], $cases));
    }

    #[DataProvider('cases')]
    public function test_totals_match_the_shared_cases(array $case): void
    {
        $totals = QuoteTotals::of($case['lines'], $case['gst_basis_points']);

        $this->assertSame($case['expected'], [
            'subtotal' => $totals->subtotalCents,
            'gst' => $totals->gstCents,
            'total' => $totals->totalCents,
        ]);
    }
}
