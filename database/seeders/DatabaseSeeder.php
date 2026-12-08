<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use App\Models\AcademicYear;
use Illuminate\Support\Facades\DB;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
    DB::transaction(function (): void {
        AcademicYear::query()
        ->where('is_archived', false)
        ->update(['is_archived' => true]);

        AcademicYear::query()->updateOrCreate(
        ['name' => '2026/2027'],
        ['google_sheet_url' => null, 'is_archived' => false],
        );
    });
    }
}
