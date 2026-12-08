<?php

namespace Database\Factories;

use App\Models\AcademicYear;
use App\Models\Rombel;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Rombel>
 */
class RombelFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'academic_year_id' => AcademicYear::factory(),
            'name' => fake()->unique()->randomElement(['X PPLG 1', 'X PPLG 2', 'XI PPLG 1', 'XI PPLG 2']),
        ];
    }
}
