<?php

namespace Database\Factories;

use App\Models\Attendance;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Post>
 */
class AttendanceFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'date' => fake()->dateTimeBetween('2026-11-01', '2026-11-30')->format('Y-m-d'),
            'clock_in' => \Illuminate\Support\Carbon::parse('2026-11-01 09:00:00'),
            'clock_out' => \Illuminate\Support\Carbon::parse('2026-11-01 18:00:00'),
            'status' => fake()->randomElement(['clock_in', 'break_in', 'break_out', 'clock_out']),
            'comment' => fake()->text(255),
        ];
    }
}
