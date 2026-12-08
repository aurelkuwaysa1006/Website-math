<?php

namespace Database\Factories;

use App\Models\LearningContent;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<LearningContent>
 */
class LearningContentFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'type' => 'materi',
            'title' => fake()->sentence(4),
            'description' => fake()->paragraph(),
            'category' => fake()->word(),
            'academic_year_id' => null,
            'rombel_id' => null,
            'file_path' => 'learning-content/example.pdf',
            'original_file_name' => 'example.pdf',
            'mime_type' => 'application/pdf',
            'file_size' => 1024,
            'answer_key_path' => null,
            'answer_key_original_file_name' => null,
        ];
    }

    public function externalLink(): static
    {
        return $this->state(fn (array $attributes) => [
            'external_url' => 'https://drive.google.com/drive/folders/'.fake()->slug(),
            'file_path' => null,
            'original_file_name' => null,
            'mime_type' => null,
            'file_size' => null,
        ]);
    }
}
