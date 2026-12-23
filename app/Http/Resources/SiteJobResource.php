<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class SiteJobResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'title' => $this->title,
            'status' => $this->status,
            'starts_at' => $this->starts_at,
            'crew' => $this->crew,
            'notes' => $this->notes,
            'quote_id' => $this->quote_id,
            'quote_number' => $this->whenLoaded('quote', fn () => $this->quote->number),
            'total_cents' => $this->whenLoaded('quote', fn () => $this->quote->total_cents),
            'customer' => new CustomerResource($this->whenLoaded('customer')),
        ];
    }
}
