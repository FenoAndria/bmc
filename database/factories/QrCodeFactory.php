<?php

namespace Database\Factories;

use App\Models\Establishment;
use App\Models\QrCode;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<QrCode>
 */
class QrCodeFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'establishment_id' => Establishment::factory(),
            'label' => 'Table '.fake()->unique()->numberBetween(1, 50),
            'is_active' => true,
        ];
    }
}
