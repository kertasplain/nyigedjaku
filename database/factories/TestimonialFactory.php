<?php

namespace Database\Factories;

use App\Models\Testimonial;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Testimonial>
 */
class TestimonialFactory extends Factory
{
    protected $model = Testimonial::class;

    public function definition(): array
    {
        return [
            'sender_name' => fake()->name(),
            'institution_name' => 'SMPN '.fake()->numberBetween(1, 5).' Magelang',
            'rating' => fake()->numberBetween(4, 5),
            'message' => fake()->paragraph(2),
            'is_published' => true,
            'sort_order' => 0,
        ];
    }
}
