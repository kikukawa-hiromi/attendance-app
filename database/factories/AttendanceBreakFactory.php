<?php

namespace Database\Factories;

use App\Models\Attendance;
use App\Models\Post;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Post>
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
            'break_in' => '09:00:00',
            'break_out' => '18:00:00',
        ];
    }
}
