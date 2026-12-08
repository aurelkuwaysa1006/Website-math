<?php

namespace Database\Factories;

use App\Models\AcademicYear;
use App\Models\Assignment;
use App\Models\LearningContent;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Assignment>
 */
class AssignmentFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'learning_content_id' => LearningContent::factory()->state(['type' => 'lkpd']),
            'academic_year_id' => AcademicYear::factory(),
            'rombel_id' => null,
            'instructions' => fake()->optional()->sentence(),
        ];
    }
}
