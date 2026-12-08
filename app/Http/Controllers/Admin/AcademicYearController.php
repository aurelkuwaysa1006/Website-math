<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AcademicYear;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class AcademicYearController extends Controller
{
    public function index(): View
    {
        $academicYears = AcademicYear::query()
            ->withCount('rombels')
            ->orderByDesc('is_archived')
            ->orderByDesc('name')
            ->paginate(15);

        return view('admin.academic-years.index', compact('academicYears'));
    }

    public function create(): View
    {
        return view('admin.academic-years.form', ['academicYear' => new AcademicYear]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:20', 'unique:tahun_ajarans,name'],
            'google_sheet_url' => ['nullable', 'url', 'max:2048'],
        ]);

        DB::transaction(function () use ($validated): void {
            AcademicYear::query()->where('is_archived', false)->update(['is_archived' => true]);
            AcademicYear::query()->create($validated);
        });

        return to_route('admin.academic-years.index')->with('status', 'Tahun ajaran berhasil ditambahkan.');
    }

    public function edit(AcademicYear $academicYear): View
    {
        return view('admin.academic-years.form', compact('academicYear'));
    }

    public function update(Request $request, AcademicYear $academicYear): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:20', 'unique:tahun_ajarans,name,'.$academicYear->id],
            'google_sheet_url' => ['nullable', 'url', 'max:2048'],
        ]);

        $academicYear->update($validated);

        return to_route('admin.academic-years.index')->with('status', 'Tahun ajaran berhasil diperbarui.');
    }

    public function archive(AcademicYear $academicYear): RedirectResponse
    {
        $academicYear->update(['is_archived' => true]);

        return to_route('admin.academic-years.index')->with('status', 'Tahun ajaran diarsipkan; data terkait tetap tersimpan.');
    }

    public function restore(AcademicYear $academicYear): RedirectResponse
    {
        DB::transaction(function () use ($academicYear): void {
            AcademicYear::query()
                ->where('id', '!=', $academicYear->id)
                ->where('is_archived', false)
                ->update(['is_archived' => true]);

            $academicYear->update(['is_archived' => false]);
        });

        return to_route('admin.academic-years.index')->with('status', 'Tahun ajaran dipulihkan menjadi aktif.');
    }
}
