<?php

namespace Database\Factories;

use App\Models\TeacherDocument;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<TeacherDocument>
 */
class TeacherDocumentFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'title' => fake()->sentence(4),
            'category' => fake()->word(),
            'academic_year_id' => null,
            'file_path' => 'teacher-documents/example.pdf',
            'original_file_name' => 'example.pdf',
            'mime_type' => 'application/pdf',
            'file_size' => 1024,
        ];
    }
}
