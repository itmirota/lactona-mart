<?php

namespace Database\Factories;

use App\Models\ShippingCourier;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ShippingCourier>
 */
class ShippingCourierFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'code' => fake()->unique()->slug(2),
            'name' => fake()->company().' Express',
            'is_enabled' => fake()->boolean(),
            'sort_order' => fake()->numberBetween(1, 100),
        ];
    }
}
