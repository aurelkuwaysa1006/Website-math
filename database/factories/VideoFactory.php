<?php

namespace Database\Factories;

use App\Models\Video;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Video>
 */
class VideoFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'title' => fake()->sentence(3),
            'description' => fake()->optional()->sentence(8),
            'file_path' => 'videos/'.fake()->uuid().'.mp4',
            'original_file_name' => 'video-pembelajaran.mp4',
            'mime_type' => 'video/mp4',
            'file_size' => fake()->numberBetween(500_000, 20_000_000),
        ];
    }
}
