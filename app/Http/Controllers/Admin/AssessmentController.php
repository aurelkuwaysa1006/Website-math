<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Assessment;
use Illuminate\Http\Request;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class AssessmentController extends Controller
{
    public function index(Request $request): View
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'type' => ['nullable', 'in:remedial,diagnostic,quiz'],
        ]);

        $assessments = Assessment::query()
            ->when(
                $filters['q'] ?? null,
                fn ($query, $search) => $query->where('title', 'like', "%{$search}%"),
            )
            ->when($filters['type'] ?? null, fn ($query, $type) => $query->where('type', $type))
            ->latest('opens_at')
            ->paginate(15)
            ->withQueryString();

        return view('admin.assessments.index', compact('assessments', 'filters'));
    }

    public function create(): View
    {
        return view('admin.assessments.form', [
            'assessment' => new Assessment,
            'types' => Assessment::TYPES,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        Assessment::query()->create($this->validateAssessment($request));

        return to_route('admin.penilaian.index')->with('status', 'Penilaian berhasil ditambahkan.');
    }

    public function edit(Assessment $assessment): View
    {
        return view('admin.assessments.form', [
            'assessment' => $assessment,
            'types' => Assessment::TYPES,
        ]);
    }

    public function update(Request $request, Assessment $assessment): RedirectResponse
    {
        $assessment->update($this->validateAssessment($request));

        return to_route('admin.penilaian.index')->with('status', 'Penilaian berhasil diperbarui.');
    }

    public function destroy(Assessment $assessment): RedirectResponse
    {
        $assessment->delete();

        return to_route('admin.penilaian.index')->with('status', 'Penilaian berhasil dihapus.');
    }

    /**
     * @return array<string, mixed>
     */
    private function validateAssessment(Request $request): array
    {
        return $request->validate([
            'type' => ['required', 'in:remedial,diagnostic,quiz'],
            'title' => ['required', 'string', 'max:180'],
            'description' => ['nullable', 'string', 'max:10000'],
            'google_form_url' => ['required', 'url', 'max:2048'],
            'opens_at' => ['required', 'date'],
            'closes_at' => ['required', 'date', 'after:opens_at'],
        ]);
    }
}
