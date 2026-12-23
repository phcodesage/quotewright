<?php

namespace App\Services;

use App\Enums\EnquiryStatus;
use App\Models\Business;
use App\Models\Enquiry;
use App\Models\Quote;
use App\Models\QuoteLine;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/** Saves a quote, its lines and its totals together, or not at all. */
class QuoteWriter
{
    public function create(Business $business, array $data): Quote
    {
        return DB::transaction(function () use ($business, $data) {
            // Raising the counter first locks the row, so two people saving at
            // the same moment can't be given the same quote number.
            $business->increment('last_quote_number');

            $quote = $business->quotes()->create([
                ...$this->fields($data),
                'enquiry_id' => $data['enquiry_id'] ?? null,
                'number' => $business->last_quote_number,
                'public_token' => Str::random(40),
            ]);

            $this->replaceLines($quote, $data['lines']);

            if ($quote->enquiry_id) {
                Enquiry::whereKey($quote->enquiry_id)->update(['status' => EnquiryStatus::Quoted]);
            }

            return $quote;
        });
    }

    public function update(Quote $quote, array $data): Quote
    {
        return DB::transaction(function () use ($quote, $data) {
            $quote->update($this->fields($data));
            $this->replaceLines($quote, $data['lines']);

            return $quote;
        });
    }

    private function fields(array $data): array
    {
        return [
            'customer_id' => $data['customer_id'],
            'title' => $data['title'],
            'notes' => $data['notes'] ?? null,
            'valid_until' => $data['valid_until'],
        ];
    }

    private function replaceLines(Quote $quote, array $lines): void
    {
        $quote->lines()->delete();

        // One insert for the lot, however many lines there are.
        QuoteLine::insert(array_map(fn (array $line, int $position) => [
            'quote_id' => $quote->id,
            'position' => $position,
            'description' => $line['description'],
            'quantity_hundredths' => $line['quantity_hundredths'],
            'unit' => $line['unit'],
            'unit_price_cents' => $line['unit_price_cents'],
            'is_optional' => $line['is_optional'] ?? false,
            // Extras start switched off: the customer adds them.
            'is_selected' => ! ($line['is_optional'] ?? false),
        ], array_values($lines), array_keys(array_values($lines))));

        $quote->recalculate();
    }
}
