<?php

namespace Database\Factories;

use App\Models\Assessment;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Assessment>
 */
class AssessmentFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'type' => 'quiz',
            'title' => fake()->sentence(4),
            'description' => fake()->paragraph(),
            'google_form_url' => 'https://docs.google.com/forms/d/e/example/viewform',
            'opens_at' => now()->subHour(),
            'closes_at' => now()->addDay(),
        ];
    }
}
