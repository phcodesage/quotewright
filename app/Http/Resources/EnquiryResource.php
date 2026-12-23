<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class EnquiryResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'title' => $this->title,
            'details' => $this->details,
            'source' => $this->source,
            'status' => $this->status,
            'received_at' => $this->created_at,
            'customer' => new CustomerResource($this->whenLoaded('customer')),
        ];
    }
}
