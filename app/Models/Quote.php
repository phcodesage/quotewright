<?php

namespace App\Models;

use App\Enums\QuoteStatus;
use App\Models\Concerns\BelongsToBusiness;
use App\Support\QuoteTotals;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Quote extends Model
{
    use BelongsToBusiness;

    protected $guarded = [];

    protected $attributes = ['status' => 'draft'];

    protected function casts(): array
    {
        return [
            'status' => QuoteStatus::class,
            'valid_until' => 'immutable_date:Y-m-d',
            'sent_at' => 'immutable_datetime',
            'decided_at' => 'immutable_datetime',
        ];
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function lines(): HasMany
    {
        return $this->hasMany(QuoteLine::class)->orderBy('position');
    }

    public function siteJob(): HasOne
    {
        return $this->hasOne(SiteJob::class);
    }

    /** A sent quote is still good on its last day, in the business's own time zone. */
    public function hasExpired(): bool
    {
        return $this->status === QuoteStatus::Sent
            && $this->valid_until->toDateString() < $this->business->today()->toDateString();
    }

    /** What people see: "expired" is worked out from the date, never stored. */
    public function displayStatus(): string
    {
        return $this->hasExpired() ? 'expired' : $this->status->value;
    }

    public function scopeWithDisplayStatus(Builder $query, string $status, string $today): void
    {
        match ($status) {
            'expired' => $query->where('status', 'sent')->whereDate('valid_until', '<', $today),
            'sent' => $query->where('status', 'sent')->whereDate('valid_until', '>=', $today),
            default => $query->where('status', $status),
        };
    }

    public function recalculate(): void
    {
        $totals = QuoteTotals::of(
            $this->lines()->get()->map->only(['quantity_hundredths', 'unit_price_cents', 'is_selected']),
            $this->business->gst_basis_points,
        );

        $this->update([
            'subtotal_cents' => $totals->subtotalCents,
            'gst_cents' => $totals->gstCents,
            'total_cents' => $totals->totalCents,
        ]);
    }
}
