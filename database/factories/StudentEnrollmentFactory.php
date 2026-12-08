<?php

namespace Database\Factories;

use App\Models\AcademicYear;
use App\Models\Rombel;
use App\Models\Student;
use App\Models\StudentEnrollment;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<StudentEnrollment>
 */
class StudentEnrollmentFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $academicYear = AcademicYear::factory()->create();
        $rombel = Rombel::factory()->create(['academic_year_id' => $academicYear->id]);

        return [
            'student_id' => Student::factory(),
            'academic_year_id' => $academicYear->id,
            'rombel_id' => $rombel->id,
        ];
    }
}
