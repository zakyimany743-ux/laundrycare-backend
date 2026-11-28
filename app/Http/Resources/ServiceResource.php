<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ServiceResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'category_id' => $this->category_id,
            'category' => new CategoryResource($this->whenLoaded('category')),
            'name' => $this->name,
            'slug' => $this->slug,
            'description' => $this->description,
            'price_per_kg' => (float) $this->price_per_kg,
            'estimated_duration_hours' => $this->estimated_duration_hours,
            'estimated_duration_label' => $this->estimated_duration_hours >= 24
                ? round($this->estimated_duration_hours / 24, 1) . ' hari'
                : $this->estimated_duration_hours . ' jam',
            'unit' => $this->unit,
            'image' => $this->image ? url('storage/' . $this->image) : null,
            'is_available' => $this->is_available,
            'created_at' => $this->created_at?->toISOString(),
            'updated_at' => $this->updated_at?->toISOString(),
        ];
    }
}
