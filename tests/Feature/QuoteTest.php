<?php

namespace Tests\Feature;

use App\Models\Enquiry;
use App\Models\Quote;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class QuoteTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_quote_is_saved_with_its_number_lines_and_totals(): void
    {
        $owner = $this->owner();

        $this->actingAs($owner)->postJson('/api/quotes', $this->quoteInput($this->customerOf($owner)))
            ->assertCreated()
            ->assertJsonPath('data.number', 1001)
            ->assertJsonPath('data.status', 'draft')
            ->assertJsonPath('data.subtotal_cents', 23700)
            ->assertJsonPath('data.gst_cents', 2370)
            ->assertJsonPath('data.total_cents', 26070)
            ->assertJsonPath('data.lines.1.is_selected', false);
    }

    public function test_quote_numbers_run_in_order_for_each_business(): void
    {
        [$first, $second] = [$this->owner(), $this->owner()];

        $this->assertSame([1001, 1002], [$this->draftFor($first)->number, $this->draftFor($first)->number]);
        $this->assertSame(1001, $this->draftFor($second)->number);
    }

    public function test_quoting_a_request_takes_it_off_the_board(): void
    {
        $owner = $this->owner();
        $customer = $this->customerOf($owner);
        $enquiry = $owner->business->enquiries()->create(['customer_id' => $customer->id, 'title' => 'Shed', 'source' => 'phone']);

        $this->actingAs($owner)->postJson('/api/quotes', $this->quoteInput($customer, ['enquiry_id' => $enquiry->id]))->assertCreated();

        $this->assertSame('quoted', Enquiry::sole()->status->value);
    }

    public function test_missing_details_are_named_line_by_line(): void
    {
        $owner = $this->owner();
        $input = $this->quoteInput($this->customerOf($owner), ['title' => '']);
        $input['lines'][0]['description'] = '';
        $input['lines'][1]['unit_price_cents'] = null;

        $this->actingAs($owner)->postJson('/api/quotes', $input)
            ->assertUnprocessable()
            ->assertJsonValidationErrors([
                'title' => 'Say what the job is.',
                'lines.0.description' => 'Describe this line.',
                'lines.1.unit_price_cents' => 'Enter a price.',
            ]);

        $this->assertSame(0, Quote::count());
    }

    public function test_a_sent_quote_cannot_be_changed_deleted_or_sent_again(): void
    {
        $owner = $this->owner();
        $quote = $this->sentFor($owner);
        $this->actingAs($owner);

        $this->putJson("/api/quotes/{$quote->id}", $this->quoteInput($quote->customer))->assertConflict();
        $this->deleteJson("/api/quotes/{$quote->id}")->assertConflict();
        $this->postJson("/api/quotes/{$quote->id}/send")->assertConflict();
    }

    public function test_a_draft_past_its_date_cannot_be_sent(): void
    {
        $owner = $this->owner();
        $quote = $this->draftFor($owner, ['valid_until' => '2020-01-01']);

        $this->actingAs($owner)->postJson("/api/quotes/{$quote->id}/send")->assertUnprocessable();
    }

    public function test_the_list_filters_and_searches(): void
    {
        $owner = $this->owner();
        $this->draftFor($owner, ['title' => 'Pool pump']);
        $this->sentFor($owner, ['title' => 'Oven']);
        $this->sentFor($owner, ['title' => 'Old one', 'valid_until' => '2020-01-01']);
        $this->actingAs($owner);

        $titles = fn (string $query) => $this->getJson("/api/quotes?{$query}")->assertOk()->json('data.*.title');

        $this->assertSame(['Oven'], $titles('status=sent'));
        $this->assertSame(['Old one'], $titles('status=expired'));
        $this->assertSame(['Pool pump'], $titles('search=pump'));
        $this->assertSame(['Oven'], $titles('search=1002'));
        $this->assertCount(3, $titles('search=ada'));
    }

    public function test_a_longer_list_takes_no_more_queries(): void
    {
        $owner = $this->owner();
        $this->actingAs($owner);
        $queries = function (): int {
            DB::flushQueryLog();
            DB::enableQueryLog();
            $this->getJson('/api/quotes?status=sent')->assertOk();

            return count(DB::getQueryLog());
        };

        $this->sentFor($owner);
        $withOne = $queries();
        foreach (range(1, 9) as $i) {
            $this->sentFor($owner);
        }

        $this->assertSame($withOne, $queries());
    }

    public function test_a_quote_lasts_until_the_end_of_the_day_where_the_business_is(): void
    {
        // 1 pm UTC on 5 January is midnight on 6 January in Sydney.
        $sydney = $this->sentFor($this->owner(), ['valid_until' => '2027-01-05']);
        $perth = $this->sentFor($this->owner('Australia/Perth'), ['valid_until' => '2027-01-05']);

        $this->travelTo('2027-01-05 12:59:00');
        $this->assertFalse($sydney->hasExpired());

        $this->travelTo('2027-01-05 13:00:00');
        $this->assertTrue($sydney->hasExpired());
        $this->assertFalse($perth->hasExpired());
    }
}
