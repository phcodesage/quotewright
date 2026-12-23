<?php

namespace Tests\Feature;

use App\Models\SiteJob;
use App\Services\CustomerDecision;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CustomerQuoteTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_customer_sees_a_sent_quote_but_never_a_draft(): void
    {
        $owner = $this->owner();
        $sent = $this->sentFor($owner);
        $draft = $this->draftFor($owner);

        $this->get("/q/{$sent->public_token}")->assertOk()->assertSee('Two outlets')->assertSee('$260.70');
        $this->get("/q/{$draft->public_token}")->assertNotFound();
        $this->get('/q/not-a-real-token')->assertNotFound();
    }

    public function test_someone_signed_in_to_another_business_can_still_open_the_link(): void
    {
        $quote = $this->sentFor($this->owner());

        $this->actingAs($this->owner())->get("/q/{$quote->public_token}")->assertOk()->assertSee('Ada Example');
    }

    public function test_accepting_with_an_extra_updates_the_total_and_makes_one_job(): void
    {
        $quote = $this->sentFor($this->owner());
        $extra = $quote->lines()->where('is_optional', true)->sole();

        $this->post("/q/{$quote->public_token}", ['answer' => 'accept', 'name' => 'Ada', 'extras' => [$extra->id]])
            ->assertRedirect("/q/{$quote->public_token}");

        $quote->refresh();
        $this->assertSame('accepted', $quote->displayStatus());
        $this->assertSame('Ada', $quote->decided_by);
        $this->assertSame(36850, $quote->total_cents);
        $this->assertSame('to_book', SiteJob::sole()->status->value);
    }

    public function test_only_the_first_answer_counts(): void
    {
        $quote = $this->sentFor($this->owner());
        $url = "/q/{$quote->public_token}";

        $this->post($url, ['answer' => 'accept', 'name' => 'Ada']);
        $this->post($url, ['answer' => 'accept', 'name' => 'Ada'])->assertSessionHas('message');
        $this->post($url, ['answer' => 'decline', 'name' => 'Bob'])->assertSessionHas('message');

        $this->assertSame('accepted', $quote->refresh()->status->value);
        $this->assertSame(1, SiteJob::count());
    }

    public function test_two_tabs_holding_the_same_quote_cannot_both_accept(): void
    {
        $quote = $this->sentFor($this->owner());
        [$tabOne, $tabTwo] = [$quote->fresh(), $quote->fresh()];
        $decision = app(CustomerDecision::class);

        $this->assertTrue($decision->accept($tabOne, 'Ada', []));
        $this->assertFalse($decision->accept($tabTwo, 'Ada', []));
        $this->assertSame(1, SiteJob::count());
    }

    public function test_an_extra_from_another_quote_is_ignored(): void
    {
        $owner = $this->owner();
        $quote = $this->sentFor($owner);
        $other = $this->sentFor($owner)->lines()->where('is_optional', true)->sole();

        $this->post("/q/{$quote->public_token}", ['answer' => 'accept', 'name' => 'Ada', 'extras' => [$other->id]]);

        $this->assertSame(26070, $quote->refresh()->total_cents);
        $this->assertFalse($other->refresh()->is_selected);
    }

    public function test_a_quote_that_ran_out_cannot_be_accepted(): void
    {
        $quote = $this->sentFor($this->owner(), ['valid_until' => '2020-01-01']);

        $this->post("/q/{$quote->public_token}", ['answer' => 'accept', 'name' => 'Ada'])->assertSessionHas('message');

        $this->assertSame('sent', $quote->refresh()->status->value);
    }

    public function test_a_name_is_needed(): void
    {
        $quote = $this->sentFor($this->owner());

        $this->post("/q/{$quote->public_token}", ['answer' => 'accept', 'name' => ''])->assertSessionHasErrors('name');
    }
}
