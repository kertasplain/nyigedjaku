<?php

namespace Database\Factories;

use App\Models\Room;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Room>
 */
class RoomFactory extends Factory
{
    protected $model = Room::class;

    public function definition(): array
    {
        return [
            'name' => 'Ruang '.fake()->words(2, true),
            'code' => strtoupper(fake()->unique()->bothify('RM-###')),
            'capacity' => fake()->randomElement([20, 40, 80, 150]),
            'location' => 'Lantai '.fake()->numberBetween(1, 3).' Gedung DISPUSPA',
            'facilities' => ['AC', 'Proyektor', 'Sound System', 'Wi-Fi'],
            'description' => fake()->sentence(12),
            'is_active' => true,
        ];
    }
}
