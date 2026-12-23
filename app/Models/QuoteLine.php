<?php

namespace App\Models;

use App\Support\QuoteTotals;
use Illuminate\Database\Eloquent\Model;

class QuoteLine extends Model
{
    public $timestamps = false;

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'quantity_hundredths' => 'integer',
            'unit_price_cents' => 'integer',
            'is_optional' => 'boolean',
            'is_selected' => 'boolean',
        ];
    }

    public function totalCents(): int
    {
        return QuoteTotals::lineCents($this->quantity_hundredths, $this->unit_price_cents);
    }
}
