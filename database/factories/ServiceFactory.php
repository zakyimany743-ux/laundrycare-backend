<?php

namespace Database\Factories;

use App\Models\Category;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

class ServiceFactory extends Factory
{
    public function definition(): array
    {
        $name = fake()->unique()->words(3, true);
        return [
            'category_id' => Category::factory(),
            'name' => ucfirst($name),
            'slug' => Str::slug($name),
            'description' => fake()->paragraph(),
            'price_per_kg' => fake()->numberBetween(5000, 80000),
            'estimated_duration_hours' => fake()->randomElement([6, 12, 24, 48, 72, 96]),
            'unit' => 'kg',
            'is_available' => true,
        ];
    }
}
