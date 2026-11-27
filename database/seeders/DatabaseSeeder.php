<?php

namespace Database\Seeders;

use App\Models\Establishment;
use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        User::factory()->create(config('auth.manager'));

        $establishment = Establishment::create([
            'name' => 'Café des Arts',
            'thank_you_message' => 'Merci beaucoup ! Toute l\'équipe du Café des Arts vous souhaite une belle journée.',
        ]);

        $establishment->employees()->createMany([
            ['name' => 'Camille'],
            ['name' => 'Léo'],
        ]);

        $establishment->qrCodes()->createMany([
            ['label' => 'Table 5'],
            ['label' => 'Comptoir'],
        ]);
    }
}
