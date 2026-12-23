<?php

namespace App\Services;

use App\Enums\EnquiryStatus;
use App\Enums\JobStatus;
use App\Enums\QuoteStatus;
use App\Models\Business;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Gives each visitor their own copy of a made-up electrical business, so they
 * can change anything without seeing or breaking someone else's. Every name,
 * phone number and address in here is invented.
 */
class DemoWorkspace
{
    public function __construct(private QuoteWriter $quotes) {}

    public function create(): User
    {
        return DB::transaction(function () {
            Business::where('is_demo', true)->where('created_at', '<', now()->subDay())->delete();

            $business = Business::create([
                'name' => 'Banksia Road Electrical',
                'trade' => 'Electrician',
                'phone' => '(02) 5550 0142',
                'email' => 'office@banksiaroad.example',
                'is_demo' => true,
                'last_quote_number' => 1040,
            ]);

            $user = $business->hasMany(User::class)->create([
                'name' => 'Demo user',
                'email' => 'demo-'.Str::lower(Str::random(20)).'@quotewright.example',
                'password' => Str::random(40),
            ]);

            $this->fill($business->refresh());

            return $user;
        });
    }

    private function fill(Business $business): void
    {
        $data = require database_path('demo/electrician.php');
        $today = $business->today();

        $customers = collect($data['customers'])->map(fn (array $c) => $business->customers()->create([
            'name' => $c[0],
            'phone' => $c[1],
            'email' => Str::slug($c[0], '.').'@mail.example',
            'street' => $c[2],
            'suburb' => $c[3],
        ]));

        foreach ($data['enquiries'] as [$customer, $title, $details, $source, $hoursAgo]) {
            $enquiry = $business->enquiries()->make([
                'customer_id' => $customers[$customer]->id,
                'title' => $title,
                'details' => $details,
                'source' => $source,
                'status' => EnquiryStatus::New,
            ]);
            $enquiry->created_at = now()->subHours($hoursAgo);
            $enquiry->save();
        }

        foreach ($data['quotes'] as $q) {
            $quote = $this->quotes->create($business, [
                'customer_id' => $customers[$q['customer']]->id,
                'title' => $q['title'],
                'notes' => $q['notes'] ?? null,
                'valid_until' => $today->subDays($q['sent'] ?? 0)->addDays(30 - ($q['short'] ?? 0))->toDateString(),
                'lines' => array_map(fn (array $l) => [
                    'description' => $l[0],
                    'quantity_hundredths' => (int) round($l[1] * 100),
                    'unit' => $l[2],
                    'unit_price_cents' => (int) round($l[3] * 100),
                    'is_optional' => $l[4] ?? false,
                ], $q['lines']),
            ]);

            $status = QuoteStatus::from($q['status']);
            $sentAt = isset($q['sent']) ? $today->subDays($q['sent'])->setTime(16, 20)->utc() : null;
            $decidedAt = isset($q['decided']) ? $today->subDays($q['decided'])->setTime(9, 5)->utc() : null;

            $quote->forceFill([
                'status' => $status,
                'sent_at' => $sentAt,
                'decided_at' => $decidedAt,
                'decided_by' => $decidedAt ? $customers[$q['customer']]->name : null,
                'created_at' => $sentAt ?? now()->subHours(5),
            ])->save();

            if ($status === QuoteStatus::Accepted) {
                $this->bookJob($business, $quote, $q['job'], $today);
            }
        }
    }

    private function bookJob(Business $business, $quote, array $job, $today): void
    {
        $startsAt = null;

        if (isset($job['day'])) {
            [$hour, $minute] = explode(':', $job['at']);
            // Days count from this Monday, so the week on screen is never empty.
            $startsAt = $today->startOfWeek()->addDays($job['day'])->setTime((int) $hour, (int) $minute);
        }

        $status = match (true) {
            $startsAt === null => JobStatus::ToBook,
            $startsAt->isSameDay($today) => JobStatus::InProgress,
            $startsAt < $today => JobStatus::Done,
            default => JobStatus::Booked,
        };

        $business->siteJobs()->create([
            'customer_id' => $quote->customer_id,
            'quote_id' => $quote->id,
            'title' => $quote->title,
            'status' => $status,
            'starts_at' => $startsAt?->utc(),
            'crew' => $job['crew'] ?? null,
            'notes' => $job['notes'] ?? null,
        ]);
    }
}
