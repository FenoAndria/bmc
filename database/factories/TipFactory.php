<?php

namespace Database\Factories;

use App\Enums\TipStatus;
use App\Models\Establishment;
use App\Models\QrCode;
use App\Models\Tip;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Tip>
 */
class TipFactory extends Factory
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
            'qr_code_id' => fn (array $attributes) => QrCode::factory()->create(['establishment_id' => $attributes['establishment_id']]),
            'employee_id' => null,
            'amount' => fake()->randomElement([200, 500, 1000]),
            'currency' => 'eur',
            'status' => TipStatus::Pending,
        ];
    }
}
