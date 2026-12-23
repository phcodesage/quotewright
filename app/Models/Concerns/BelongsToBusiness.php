<?php

namespace App\Models\Concerns;

use App\Models\Business;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Auth;

/**
 * Keeps one business from ever reading another's records: when someone is
 * signed in, every query on the model is limited to their business.
 */
trait BelongsToBusiness
{
    protected static function bootBelongsToBusiness(): void
    {
        static::addGlobalScope('business', function (Builder $query) {
            if ($user = Auth::user()) {
                $query->where($query->getModel()->qualifyColumn('business_id'), $user->business_id);
            }
        });

        static::creating(function ($model) {
            $model->business_id ??= Auth::user()?->business_id;
        });
    }

    public function business(): BelongsTo
    {
        return $this->belongsTo(Business::class);
    }
}
