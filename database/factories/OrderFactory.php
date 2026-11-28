<?php

namespace Database\Factories;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

class OrderFactory extends Factory
{
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'status' => fake()->randomElement(['pending', 'accepted', 'in_process', 'completed']),
            'payment_status' => fake()->randomElement(['unpaid', 'paid']),
            'payment_method' => fake()->randomElement(['cash', 'transfer', 'ewallet', 'qris']),
            'total_weight_kg' => fake()->randomFloat(2, 1, 10),
            'delivery_fee' => fake()->numberBetween(0, 15000),
            'discount' => 0,
            'total_amount' => fake()->numberBetween(20000, 200000),
            'pickup_address' => fake()->address(),
            'delivery_address' => fake()->address(),
            'pickup_at' => fake()->dateTimeBetween('now', '+2 days'),
            'user_notes' => fake()->optional()->sentence(),
        ];
    }
}
