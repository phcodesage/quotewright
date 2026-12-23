<?php

namespace Tests\Feature;

use App\Models\Business;
use App\Models\Customer;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class WorkspaceTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_api_needs_a_session(): void
    {
        foreach (['me', 'board', 'quotes', 'customers', 'enquiries', 'jobs'] as $path) {
            $this->getJson("/api/{$path}")->assertUnauthorized();
        }
    }

    public function test_opening_the_demo_signs_in_to_a_filled_workspace(): void
    {
        $this->postJson('/api/demo')->assertCreated()->assertJsonPath('data.business.name', 'Banksia Road Electrical');

        $board = $this->getJson('/api/board')->assertOk()->json('data');

        $this->assertSame(4, $board['lanes']['enquiries']['count']);
        $this->assertSame(2, $board['lanes']['drafts']['count']);
        $this->assertSame(3, $board['lanes']['waiting']['count']);
        $this->assertSame(2, $board['lanes']['to_book']['count']);
        $this->assertCount(5, $board['week']);
    }

    public function test_each_visitor_gets_their_own_copy_and_old_ones_are_cleared(): void
    {
        $this->postJson('/api/demo');
        $this->travel(25)->hours();
        $this->postJson('/api/demo');

        $this->assertSame(1, Business::count());
        $this->assertSame(1, User::count());
        $this->assertSame(12, Customer::withoutGlobalScopes()->count());
    }

    public function test_one_business_cannot_reach_anothers_records(): void
    {
        $theirs = $this->owner();
        $quote = $this->sentFor($theirs);
        $enquiry = $theirs->business->enquiries()->create(['customer_id' => $quote->customer_id, 'title' => 'Shed', 'source' => 'phone']);
        $job = $theirs->business->siteJobs()->create(['customer_id' => $quote->customer_id, 'quote_id' => $quote->id, 'title' => 'Job']);

        $this->actingAs($this->owner());

        $this->getJson("/api/quotes/{$quote->id}")->assertNotFound();
        $this->getJson("/api/customers/{$quote->customer_id}")->assertNotFound();
        $this->getJson("/api/enquiries/{$enquiry->id}")->assertNotFound();
        $this->patchJson("/api/jobs/{$job->id}", ['crew' => 'Me'])->assertNotFound();
        $this->getJson('/api/quotes')->assertJsonCount(0, 'data');
        $this->postJson('/api/quotes', $this->quoteInput($quote->customer()->withoutGlobalScopes()->sole()))
            ->assertJsonValidationErrors('customer_id');
    }
}
