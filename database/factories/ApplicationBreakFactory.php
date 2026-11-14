<?php

namespace Database\Factories;

use App\Models\Application;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Post>
 */
class ApplicationBreakFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'application_id' => Application::factory(),
            'break_in' => \Illuminate\Support\Carbon::parse('2026-11-01 12:00:00'),
            'break_out' => \Illuminate\Support\Carbon::parse('2026-11-01 13:00:00'),
        ];
    }
}
