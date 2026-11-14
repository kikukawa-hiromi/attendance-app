<?php

namespace Database\Factories;

use App\Models\Application;
use App\Models\Attendance;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Post>
 */
class ApplicationFactory extends Factory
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
            'attendance_id' => Attendance::factory(),
            'clock_in' => \Illuminate\Support\Carbon::parse('2026-11-01 09:00:00'),
            'clock_out' => \Illuminate\Support\Carbon::parse('2026-11-01 18:00:00'),
            'comment' => fake()->text(255),
            'approval_status' => fake()->randomElement(['pending', 'approved']),
        ];
    }
}
