<?php

namespace Database\Factories;

use App\Models\Attendance;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Post>
 */
class AttendanceBreakFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'attendance_id' => Attendance::factory(),
            'break_in' => \Illuminate\Support\Carbon::parse('2026-11-01 12:00:00'),
            'break_out' => \Illuminate\Support\Carbon::parse('2026-11-01 13:00:00'),
        ];
    }
}
