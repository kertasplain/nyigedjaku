<?php

namespace Database\Factories;

use App\Models\BlackoutDate;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<BlackoutDate>
 */
class BlackoutDateFactory extends Factory
{
    protected $model = BlackoutDate::class;

    public function definition(): array
    {
        return [
            'date' => fake()->unique()->dateTimeBetween('+5 days', '+90 days')->format('Y-m-d'),
            'reason' => 'Pemeliharaan Gedung / Hari Libur',
            'scope' => BlackoutDate::SCOPE_ALL,
        ];
    }
}
