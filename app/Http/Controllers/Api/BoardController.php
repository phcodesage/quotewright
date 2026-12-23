<?php

namespace App\Http\Controllers\Api;

use App\Http\Resources\EnquiryResource;
use App\Http\Resources\QuoteResource;
use App\Http\Resources\SiteJobResource;
use App\Models\Enquiry;
use App\Models\Quote;
use App\Models\SiteJob;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class BoardController
{
    private const LANE_SIZE = 5;

    public function __invoke(Request $request): JsonResponse
    {
        $today = $request->user()->business->today();
        $monday = $today->startOfWeek();

        $waiting = fn () => Quote::withDisplayStatus('sent', $today->toDateString());

        return response()->json(['data' => [
            'today' => $today->toDateString(),
            'monday' => $monday->toDateString(),
            'summary' => [
                'waiting_cents' => (int) $waiting()->sum('total_cents'),
                'ending_soon' => $waiting()->whereDate('valid_until', '<=', $today->addDays(7)->toDateString())->count(),
                'accepted_this_month_cents' => (int) Quote::where('status', 'accepted')
                    ->where('decided_at', '>=', $today->startOfMonth()->utc())
                    ->sum('total_cents'),
            ],
            'lanes' => [
                'enquiries' => $this->lane(Enquiry::with('customer')->where('status', 'new')->oldest(), EnquiryResource::class),
                'drafts' => $this->lane(Quote::with('customer', 'business')->where('status', 'draft')->latest(), QuoteResource::class),
                'waiting' => $this->lane($waiting()->with('customer', 'business')->orderBy('valid_until'), QuoteResource::class),
                'to_book' => $this->lane(SiteJob::with('customer', 'quote')->where('status', 'to_book')->oldest(), SiteJobResource::class),
            ],
            'week' => SiteJobResource::collection(
                SiteJob::with('customer', 'quote')
                    ->where('starts_at', '>=', $monday->utc())
                    ->where('starts_at', '<', $monday->addWeek()->utc())
                    ->orderBy('starts_at')
                    ->get()
            ),
        ]]);
    }

    private function lane(Builder $query, string $resource): array
    {
        return [
            'count' => (clone $query)->count(),
            'items' => $resource::collection($query->limit(self::LANE_SIZE)->get()),
        ];
    }
}
