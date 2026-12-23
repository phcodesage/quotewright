<?php

namespace Tests;

use App\Models\Business;
use App\Models\Customer;
use App\Models\Quote;
use App\Models\User;
use App\Services\QuoteWriter;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        // The PHP tests don't need the built scripts and styles.
        $this->withoutVite();
    }

    protected function owner(string $timezone = 'Australia/Sydney'): User
    {
        $business = Business::create(['name' => 'Test Electrical', 'trade' => 'Electrician', 'timezone' => $timezone])->refresh();

        return User::create([
            'business_id' => $business->id,
            'name' => 'Owner',
            'email' => uniqid().'@example.test',
            'password' => 'secret',
        ]);
    }

    protected function customerOf(User $owner, string $name = 'Ada Example'): Customer
    {
        return $owner->business->customers()->create(['name' => $name, 'suburb' => 'Hamilton']);
    }

    protected function quoteInput(Customer $customer, array $changes = []): array
    {
        return [
            'customer_id' => $customer->id,
            'title' => 'Two outlets',
            'valid_until' => $customer->business->today()->addDays(30)->toDateString(),
            'lines' => [
                ['description' => 'Outlet', 'quantity_hundredths' => 200, 'unit' => 'each', 'unit_price_cents' => 11850],
                ['description' => 'Timer', 'quantity_hundredths' => 100, 'unit' => 'each', 'unit_price_cents' => 9800, 'is_optional' => true],
            ],
            ...$changes,
        ];
    }

    protected function draftFor(User $owner, array $changes = []): Quote
    {
        return app(QuoteWriter::class)->create($owner->business, $this->quoteInput($this->customerOf($owner), $changes));
    }

    protected function sentFor(User $owner, array $changes = []): Quote
    {
        return tap($this->draftFor($owner, $changes))->update(['status' => 'sent', 'sent_at' => now()]);
    }
}
