<?php

namespace App\Services;

use App\Enums\QuoteStatus;
use App\Models\Quote;
use Illuminate\Support\Facades\DB;

/** What happens when a customer answers a quote on their own page. */
class CustomerDecision
{
    /** @param list<int> $extraIds optional lines the customer switched on */
    public function accept(Quote $quote, string $name, array $extraIds): bool
    {
        return DB::transaction(function () use ($quote, $name, $extraIds) {
            if (! $this->claim($quote, QuoteStatus::Accepted, $name)) {
                return false;
            }

            $quote->lines()->where('is_optional', true)->update(['is_selected' => false]);
            $quote->lines()->where('is_optional', true)->whereKey($extraIds)->update(['is_selected' => true]);
            $quote->recalculate();

            $quote->siteJob()->create([
                'business_id' => $quote->business_id,
                'customer_id' => $quote->customer_id,
                'title' => $quote->title,
            ]);

            return true;
        });
    }

    public function decline(Quote $quote, string $name): bool
    {
        return $this->claim($quote, QuoteStatus::Declined, $name);
    }

    /**
     * Only the first answer counts. The status check is part of the UPDATE, so
     * a double tap or two open tabs can't both win and book the job twice.
     */
    private function claim(Quote $quote, QuoteStatus $answer, string $name): bool
    {
        if ($quote->hasExpired()) {
            return false;
        }

        $claimed = Quote::withoutGlobalScope('business')
            ->whereKey($quote->id)
            ->where('status', QuoteStatus::Sent)
            ->update(['status' => $answer, 'decided_at' => now(), 'decided_by' => $name]);

        $quote->refresh();

        return $claimed === 1;
    }
}
