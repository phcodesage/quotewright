<?php

namespace App\Http\Controllers\Api;

use App\Enums\QuoteStatus;
use App\Http\Requests\SaveQuoteRequest;
use App\Http\Resources\QuoteResource;
use App\Models\Quote;
use App\Services\QuoteWriter;
use Illuminate\Http\Request;

class QuoteController
{
    public function index(Request $request)
    {
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', 'in:draft,sent,accepted,declined,expired'],
        ]);

        $search = trim($filters['search'] ?? '');
        $today = $request->user()->business->today()->toDateString();

        return QuoteResource::collection(
            Quote::with('customer', 'business')
                ->when($filters['status'] ?? null, fn ($q, $status) => $q->withDisplayStatus($status, $today))
                ->when($search !== '', fn ($q) => $q->where(fn ($q) => $q
                    ->where('title', 'like', "%{$search}%")
                    ->orWhere('number', 'like', "{$search}%")
                    ->orWhereHas('customer', fn ($c) => $c->where('name', 'like', "%{$search}%"))))
                ->orderByDesc('number')
                ->paginate(20)
        );
    }

    public function store(SaveQuoteRequest $request, QuoteWriter $writer)
    {
        return $this->full($writer->create($request->user()->business, $request->validated()));
    }

    public function show(Quote $quote)
    {
        return $this->full($quote);
    }

    public function update(SaveQuoteRequest $request, Quote $quote, QuoteWriter $writer)
    {
        abort_unless($quote->status === QuoteStatus::Draft, 409, 'This quote has been sent, so it can no longer be changed.');

        return $this->full($writer->update($quote, $request->validated()));
    }

    public function destroy(Quote $quote)
    {
        abort_unless($quote->status === QuoteStatus::Draft, 409, 'Only a draft can be deleted.');

        $quote->delete();

        return response()->noContent();
    }

    public function send(Request $request, Quote $quote)
    {
        abort_unless($quote->status === QuoteStatus::Draft, 409, 'This quote has already been sent.');
        abort_if(
            $quote->valid_until->toDateString() < $request->user()->business->today()->toDateString(),
            422,
            'The "good until" date has passed. Change it, then send.',
        );

        $quote->update(['status' => QuoteStatus::Sent, 'sent_at' => now()]);

        return $this->full($quote);
    }

    private function full(Quote $quote): QuoteResource
    {
        return new QuoteResource($quote->load('customer', 'lines', 'siteJob'));
    }
}
