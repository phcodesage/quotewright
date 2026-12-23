<?php

namespace App\Models;

use App\Enums\JobStatus;
use App\Models\Concerns\BelongsToBusiness;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SiteJob extends Model
{
    use BelongsToBusiness;

    protected $guarded = [];

    protected $attributes = ['status' => 'to_book'];

    protected function casts(): array
    {
        return ['status' => JobStatus::class, 'starts_at' => 'immutable_datetime'];
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function quote(): BelongsTo
    {
        return $this->belongsTo(Quote::class);
    }
}
