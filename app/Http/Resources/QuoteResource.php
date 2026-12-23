<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class QuoteResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'number' => $this->number,
            'title' => $this->title,
            'notes' => $this->notes,
            'status' => $this->displayStatus(),
            'valid_until' => $this->valid_until->toDateString(),
            'subtotal_cents' => $this->subtotal_cents,
            'gst_cents' => $this->gst_cents,
            'total_cents' => $this->total_cents,
            'created_at' => $this->created_at,
            'sent_at' => $this->sent_at,
            'decided_at' => $this->decided_at,
            'decided_by' => $this->decided_by,
            'customer_url' => $this->sent_at ? route('customer-quote', $this->public_token) : null,
            'customer' => new CustomerResource($this->whenLoaded('customer')),
            'job' => new SiteJobResource($this->whenLoaded('siteJob')),
            'lines' => $this->whenLoaded('lines', fn () => $this->lines->map(fn ($line) => [
                'id' => $line->id,
                'description' => $line->description,
                'quantity_hundredths' => $line->quantity_hundredths,
                'unit' => $line->unit,
                'unit_price_cents' => $line->unit_price_cents,
                'total_cents' => $line->totalCents(),
                'is_optional' => $line->is_optional,
                'is_selected' => $line->is_selected,
            ])),
        ];
    }
}
