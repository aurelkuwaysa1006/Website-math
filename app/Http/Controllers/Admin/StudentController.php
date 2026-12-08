<?php

namespace App\Http\Controllers\Admin;

use App\Exceptions\StudentImportException;
use App\Http\Controllers\Controller;
use App\Models\AcademicYear;
use App\Models\Rombel;
use App\Models\Student;
use App\Services\StudentImportService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class StudentController extends Controller
{
    public function __construct(private StudentImportService $studentImports) {}

    public function index(Request $request): View
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'academic_year_id' => ['nullable', 'integer', 'exists:tahun_ajarans,id'],
        ]);
        $activeYear = AcademicYear::query()->where('is_archived', false)->latest()->first();
        $selectedYearId = $filters['academic_year_id'] ?? $activeYear?->id;
        $academicYears = AcademicYear::query()->orderByDesc('name')->get();

        if ($filters['q'] ?? null) {
            $students = Student::query()
                ->where(function ($query) use ($filters) {
                    $search = $filters['q'];

                    $query->where('name', 'like', "%{$search}%")
                        ->orWhere('nis', 'like', "%{$search}%")
                        ->orWhere('rayon', 'like', "%{$search}%");
                })
                ->when(
                    $selectedYearId,
                    fn ($query, $yearId) => $query->whereHas(
                        'enrollments',
                        fn ($enrollments) => $enrollments->where('academic_year_id', $yearId),
                    ),
                )
                ->with([
                    'enrollments' => fn ($query) => $query
                        ->when($selectedYearId, fn ($query) => $query->where('academic_year_id', $selectedYearId))
                        ->with(['rombel', 'academicYear']),
                ])
                ->orderBy('name')
                ->paginate(20)
                ->withQueryString();

            return view('admin.students.index', [
                'students' => $students,
                'academicYears' => $academicYears,
                'selectedYearId' => $selectedYearId,
                'searchMode' => true,
            ]);
        }

        $rombels = Rombel::query()
            ->when(
                $selectedYearId,
                fn ($query, $yearId) => $query->where('academic_year_id', $yearId),
            )
            ->with('academicYear')
            ->withCount('enrollments')
            ->withMin('enrollments', 'created_at')
            ->orderBy('name')
            ->paginate(20)
            ->withQueryString();

        return view('admin.students.index', [
            'rombels' => $rombels,
            'academicYears' => $academicYears,
            'selectedYearId' => $selectedYearId,
            'searchMode' => false,
        ]);
    }

    public function rombelStudents(Rombel $rombel): View
    {
        $students = Student::query()
            ->whereHas('enrollments', fn ($query) => $query->where('rombel_id', $rombel->id))
            ->orderBy('name')
            ->get();

        return view('admin.students.partials.rombel-students', [
            'rombel' => $rombel,
            'students' => $students,
        ]);
    }

    public function importForm(): View
    {
        return view('admin.students.import', [
            'academicYears' => $this->academicYears(),
        ]);
    }

    public function import(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'academic_year_id' => ['required', 'integer', 'exists:tahun_ajarans,id'],
            'file' => ['required', 'file', 'mimes:csv,txt', 'max:2048'],
        ]);

        $academicYear = AcademicYear::query()->whereKey($validated['academic_year_id'])->firstOrFail();

        try {
            $summary = $this->studentImports->importFromFile(
                $request->file('file')->getRealPath(),
                $academicYear,
            );
        } catch (StudentImportException $exception) {
            throw ValidationException::withMessages(['file' => $exception->getMessage()]);
        }

        $status = sprintf(
            'Impor selesai: %d siswa baru, %d siswa diperbarui, %d rombel baru dibuat.',
            $summary['created'],
            $summary['updated'],
            $summary['rombels_created'],
        );

        if ($summary['failed'] > 0) {
            $status .= sprintf(' %d baris gagal diimpor.', $summary['failed']);
        }

        return to_route('admin.siswa.index')
            ->with('status', $status)
            ->with('import_errors', $summary['errors']);
    }

    public function edit(Student $student): View
    {
        $activeYear = AcademicYear::query()->where('is_archived', false)->latest()->first();
        $enrollment = $student->enrollments()
            ->when($activeYear, fn ($query) => $query->where('academic_year_id', $activeYear->id))
            ->latest()
            ->first();

        return view('admin.students.form', [
            'student' => $student,
            'academicYears' => $this->academicYears(),
            'rombels' => $this->rombels($activeYear?->id),
            'selectedYearId' => $activeYear?->id,
            'selectedRombelId' => $enrollment?->rombel_id,
        ]);
    }

    public function update(Request $request, Student $student): RedirectResponse
    {
        $validated = $this->validateStudent($request, $student);
        $this->ensureEnrollment($validated);

        DB::transaction(function () use ($student, $validated): void {
            $student->update([
                'name' => $validated['name'],
                'nis' => $validated['nis'],
                'rayon' => $validated['rayon'],
            ]);

            $student->enrollments()->updateOrCreate(
                ['academic_year_id' => $validated['academic_year_id']],
                ['rombel_id' => $validated['rombel_id']],
            );
        });

        return to_route('admin.siswa.index')->with('status', 'Data siswa berhasil diperbarui.');
    }

    public function destroy(Student $student): RedirectResponse
    {
        $student->delete();

        return to_route('admin.siswa.index')->with('status', 'Data siswa berhasil dihapus.');
    }

    /**
     * @return array<string, mixed>
     */
    private function validateStudent(Request $request, ?Student $student = null): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:160'],
            'nis' => [
                'required',
                'string',
                'max:32',
                'unique:siswas,nis,'.$student?->id,
            ],
            'rayon' => ['required', 'string', 'max:100'],
            'academic_year_id' => ['required', 'integer', 'exists:tahun_ajarans,id'],
            'rombel_id' => ['required', 'integer', 'exists:rombels,id'],
        ]);
    }

    /**
     * @param  array<string, mixed>  $validated
     */
    private function ensureEnrollment(array $validated): void
    {
        $academicYear = AcademicYear::query()
            ->whereKey($validated['academic_year_id'])
            ->where('is_archived', false)
            ->first();
        $rombel = Rombel::query()->findOrFail($validated['rombel_id']);

        if ($academicYear === null || $rombel->academic_year_id !== $academicYear->id) {
            throw ValidationException::withMessages([
                'rombel_id' => 'Pilih rombel dari tahun ajaran aktif yang sama.',
            ]);
        }
    }

    private function academicYears()
    {
        return AcademicYear::query()->where('is_archived', false)->orderByDesc('name')->get();
    }

    private function rombels(?int $academicYearId)
    {
        return Rombel::query()
            ->when($academicYearId, fn ($query) => $query->where('academic_year_id', $academicYearId))
            ->orderBy('name')
            ->get();
    }
}
