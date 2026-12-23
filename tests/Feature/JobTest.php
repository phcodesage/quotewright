<?php

namespace Tests\Feature;

use App\Models\SiteJob;
use App\Models\User;
use App\Services\CustomerDecision;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class JobTest extends TestCase
{
    use RefreshDatabase;

    private function jobFor(User $owner): SiteJob
    {
        $quote = $this->sentFor($owner);
        app(CustomerDecision::class)->accept($quote, 'Ada', []);

        return $quote->siteJob()->sole();
    }

    public function test_booking_keeps_the_time_on_the_wall_across_daylight_saving(): void
    {
        $owner = $this->owner();
        $job = $this->jobFor($owner);
        $this->actingAs($owner);

        // Sydney is 11 hours ahead of UTC in summer and 10 in winter.
        $this->patchJson("/api/jobs/{$job->id}", ['starts_at_local' => '2027-01-11T07:30'])
            ->assertOk()->assertJsonPath('data.status', 'booked')->assertJsonPath('data.starts_at', '2027-01-10T20:30:00.000000Z');
        $this->patchJson("/api/jobs/{$job->id}", ['starts_at_local' => '2027-07-12T07:30'])
            ->assertJsonPath('data.starts_at', '2027-07-11T21:30:00.000000Z');
    }

    public function test_an_early_monday_job_lands_in_the_right_week(): void
    {
        $owner = $this->owner();
        $job = $this->jobFor($owner);
        $this->actingAs($owner)->patchJson("/api/jobs/{$job->id}", ['starts_at_local' => '2027-01-11T07:30']);

        $this->getJson('/api/jobs?week=2027-01-11')->assertJsonCount(1, 'data');
        $this->getJson('/api/jobs?week=2027-01-04')->assertJsonCount(0, 'data');
    }

    public function test_a_job_needs_a_day_before_it_can_start(): void
    {
        $owner = $this->owner();
        $job = $this->jobFor($owner);

        $this->actingAs($owner)->patchJson("/api/jobs/{$job->id}", ['status' => 'done'])->assertUnprocessable();
    }

    public function test_clearing_the_day_puts_a_job_back_to_be_booked(): void
    {
        $owner = $this->owner();
        $job = $this->jobFor($owner);
        $this->actingAs($owner)->patchJson("/api/jobs/{$job->id}", ['starts_at_local' => '2027-01-11T07:30', 'crew' => 'Jono']);

        $this->patchJson("/api/jobs/{$job->id}", ['starts_at_local' => null])->assertJsonPath('data.status', 'to_book');
        $this->getJson('/api/jobs')->assertJsonPath('meta.to_book.0.crew', 'Jono');
    }
}
