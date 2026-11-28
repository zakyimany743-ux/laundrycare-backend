<?php

namespace Database\Factories;

use App\Models\Service;
use Illuminate\Database\Eloquent\Factories\Factory;

class OrderItemFactory extends Factory
{
    public function definition(): array
    {
        $service = Service::factory()->create();
        $weight = fake()->randomFloat(2, 0.5, 8);
        return [
            'service_id' => $service->id,
            'service_name' => $service->name,
            'price_per_kg' => $service->price_per_kg,
            'weight_kg' => $weight,
            'subtotal' => round($service->price_per_kg * $weight, 2),
            'notes' => fake()->optional()->sentence(),
        ];
    }
}
