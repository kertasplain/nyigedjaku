<?php

namespace Database\Factories;

use App\Models\VisitSchedule;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<VisitSchedule>
 */
class VisitScheduleFactory extends Factory
{
    protected $model = VisitSchedule::class;

    public function definition(): array
    {
        $date = fake()->dateTimeBetween('now', '+30 days');

        return [
            'visit_code' => 'KJ-'.$date->format('Ymd').'-'.strtoupper(Str::random(4)),
            'institution_name' => 'SDN '.fake()->city().' '.fake()->numberBetween(1, 5),
            'pic_name' => fake()->name(),
            'phone' => '62813'.fake()->numerify('########'),
            'visit_date' => $date->format('Y-m-d'),
            'start_time' => '08:30:00',
            'end_time' => '10:30:00',
            'estimated_visitors' => fake()->numberBetween(20, 80),
            'actual_visitors' => null,
            'purpose' => 'Wisata literasi dan pengenalan layanan perpustakaan.',
            'status' => VisitSchedule::STATUS_PENDING,
        ];
    }

    public function approved(): static
    {
        return $this->state(fn () => [
            'status' => VisitSchedule::STATUS_APPROVED,
        ]);
    }
}
