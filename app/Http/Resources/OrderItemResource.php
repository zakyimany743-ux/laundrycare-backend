<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class OrderItemResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'service_id' => $this->service_id,
            'service_name' => $this->service_name,
            'price_per_kg' => (float) $this->price_per_kg,
            'weight_kg' => (float) $this->weight_kg,
            'subtotal' => (float) $this->subtotal,
            'notes' => $this->notes,
            'service' => new ServiceResource($this->whenLoaded('service')),
        ];
    }
}
