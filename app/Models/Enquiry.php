<?php

namespace App\Models;

use App\Enums\EnquiryStatus;
use App\Models\Concerns\BelongsToBusiness;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Enquiry extends Model
{
    use BelongsToBusiness;

    protected $guarded = [];

    protected $attributes = ['status' => 'new'];

    protected function casts(): array
    {
        return ['status' => EnquiryStatus::class];
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }
}
