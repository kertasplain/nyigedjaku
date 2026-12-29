<?php

namespace Database\Factories;

use App\Models\Room;
use App\Models\RoomBooking;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<RoomBooking>
 */
class RoomBookingFactory extends Factory
{
    protected $model = RoomBooking::class;

    public function definition(): array
    {
        $date = fake()->dateTimeBetween('now', '+30 days');

        return [
            'booking_code' => 'BK-'.$date->format('Ymd').'-'.strtoupper(Str::random(4)),
            'room_id' => Room::factory(),
            'borrower_name' => fake()->name(),
            'organization' => fake()->company(),
            'phone' => '62812'.fake()->numerify('########'),
            'event_title' => 'Kegiatan '.fake()->words(3, true),
            'booking_date' => $date->format('Y-m-d'),
            'start_time' => '09:00:00',
            'end_time' => '11:00:00',
            'status' => RoomBooking::STATUS_PENDING,
            'notes' => fake()->optional()->sentence(),
        ];
    }

    public function approved(): static
    {
        return $this->state(fn () => [
            'status' => RoomBooking::STATUS_APPROVED,
        ]);
    }
}
