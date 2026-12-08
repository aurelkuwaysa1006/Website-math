<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AcademicYear;
use App\Models\Rombel;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class RecapController extends Controller
{
    public function index(): View
    {
        $academicYears = AcademicYear::query()
            ->withCount('rombels')
            ->orderByDesc('name')
            ->paginate(15);

        return view('admin.recaps.index', compact('academicYears'));
    }

    public function show(AcademicYear $academicYear): View
    {
        $rombels = $academicYear->rombels()
            ->orderBy('name')
            ->get();

        return view('admin.recaps.show', [
            'academicYear' => $academicYear,
            'rombels' => $rombels,
        ]);
    }

    public function update(Request $request, AcademicYear $academicYear, Rombel $rombel): RedirectResponse
    {
        abort_unless($rombel->academic_year_id === $academicYear->id, 404);

        $validated = $request->validate([
            'google_sheet_url' => ['nullable', 'url', 'max:2048'],
        ]);

        $rombel->update($validated);

        return to_route('admin.recaps.show', $academicYear)
            ->with('status', 'Tautan rekapan rombel '.$rombel->name.' berhasil diperbarui.');
    }
}
