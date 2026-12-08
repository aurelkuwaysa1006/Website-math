<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AcademicYear;
use App\Models\Rombel;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class RombelController extends Controller
{
    public function index(): View
    {
        $rombels = Rombel::query()
            ->with('academicYear')
            ->withCount('enrollments')
            ->orderByDesc('academic_year_id')
            ->orderBy('name')
            ->paginate(15);

        return view('admin.rombels.index', compact('rombels'));
    }

    public function create(): View
    {
        return view('admin.rombels.form', [
            'rombel' => new Rombel,
            'academicYears' => $this->academicYears(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $this->validateRombel($request);
        $this->ensureActiveYear((int) $validated['academic_year_id']);
        Rombel::query()->create($validated);

        return to_route('admin.rombel.index')->with('status', 'Rombel berhasil ditambahkan.');
    }

    public function edit(Rombel $rombel): View
    {
        return view('admin.rombels.form', [
            'rombel' => $rombel,
            'academicYears' => $this->academicYears(true),
        ]);
    }

    public function update(Request $request, Rombel $rombel): RedirectResponse
    {
        $validated = $this->validateRombel($request, $rombel);
        $this->ensureActiveYear((int) $validated['academic_year_id']);
        $rombel->update($validated);

        return to_route('admin.rombel.index')->with('status', 'Rombel berhasil diperbarui.');
    }

    public function destroy(Rombel $rombel): RedirectResponse
    {
        if ($rombel->assignments()->exists() || $rombel->learningContents()->exists()) {
            return back()->withErrors([
                'rombel' => 'Rombel masih dipakai materi, LKPD, soal, atau tugas. Pindahkan atau hapus kontennya terlebih dahulu.',
            ]);
        }

        DB::transaction(function () use ($rombel): void {
            $rombel->enrollments()->delete();
            $rombel->delete();
        });

        return to_route('admin.rombel.index')->with('status', 'Rombel berhasil dihapus.');
    }

    /**
     * @return array<string, mixed>
     */
    private function validateRombel(Request $request, ?Rombel $rombel = null): array
    {
        return $request->validate([
            'academic_year_id' => ['required', 'integer', 'exists:tahun_ajarans,id'],
            'name' => [
                'required',
                'string',
                'max:100',
                'unique:rombels,name,'.$rombel?->id.',id,academic_year_id,'.$request->input('academic_year_id'),
            ],
        ]);
    }

    private function ensureActiveYear(int $academicYearId): void
    {
        if (AcademicYear::query()->whereKey($academicYearId)->where('is_archived', false)->doesntExist()) {
            throw ValidationException::withMessages([
                'academic_year_id' => 'Pilih tahun ajaran aktif untuk membuat atau memindahkan rombel.',
            ]);
        }
    }

    private function academicYears(bool $includeArchived = false)
    {
        return AcademicYear::query()
            ->when(! $includeArchived, fn ($query) => $query->where('is_archived', false))
            ->orderByDesc('name')
            ->get();
    }
}
