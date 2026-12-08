<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AcademicYear;
use App\Models\TeacherDocument;
use App\Services\PrivateFileStore;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class TeacherDocumentController extends Controller
{
    public function __construct(private readonly PrivateFileStore $fileStore) {}

    public function index(): View
    {
        $documents = TeacherDocument::query()
            ->with('academicYear')
            ->latest()
            ->paginate(15);

        return view('admin.teacher-documents.index', compact('documents'));
    }

    public function create(): View
    {
        return view('admin.teacher-documents.form', [
            'document' => new TeacherDocument,
            'academicYears' => AcademicYear::query()->orderByDesc('name')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $this->validateDocument($request, true);
        $fileData = $this->fileStore->store($validated['file'], 'teacher-documents');

        TeacherDocument::query()->create([
            'title' => $validated['title'],
            'category' => $validated['category'] ?? null,
            'academic_year_id' => $validated['academic_year_id'] ?? null,
            ...$fileData,
        ]);

        return to_route('admin.teacher-documents.index')->with('status', 'Perangkat ajar berhasil ditambahkan.');
    }

    public function edit(TeacherDocument $teacherDocument): View
    {
        return view('admin.teacher-documents.form', [
            'document' => $teacherDocument,
            'academicYears' => AcademicYear::query()->orderByDesc('name')->get(),
        ]);
    }

    public function update(Request $request, TeacherDocument $teacherDocument): RedirectResponse
    {
        $validated = $this->validateDocument($request, false);
        $attributes = [
            'title' => $validated['title'],
            'category' => $validated['category'] ?? null,
            'academic_year_id' => $validated['academic_year_id'] ?? null,
        ];
        $oldPath = null;

        if (isset($validated['file'])) {
            $oldPath = $teacherDocument->file_path;
            $attributes = [...$attributes, ...$this->fileStore->store($validated['file'], 'teacher-documents')];
        }

        $teacherDocument->update($attributes);

        if ($oldPath !== null) {
            $this->fileStore->delete($oldPath);
        }

        return to_route('admin.teacher-documents.index')->with('status', 'Perangkat ajar berhasil diperbarui.');
    }

    public function destroy(TeacherDocument $teacherDocument): RedirectResponse
    {
        $path = $teacherDocument->file_path;
        $teacherDocument->delete();
        $this->fileStore->delete($path);

        return to_route('admin.teacher-documents.index')->with('status', 'Perangkat ajar berhasil dihapus.');
    }

    public function download(TeacherDocument $teacherDocument): StreamedResponse
    {
        return $this->fileStore->download(
            $teacherDocument->file_path,
            $teacherDocument->original_file_name,
        );
    }

    /**
     * @return array<string, mixed>
     */
    private function validateDocument(Request $request, bool $isCreating): array
    {
        return $request->validate([
            'title' => ['required', 'string', 'max:180'],
            'category' => ['nullable', 'string', 'max:120'],
            'academic_year_id' => ['nullable', 'integer', 'exists:tahun_ajarans,id'],
            'file' => [
                $isCreating ? 'required' : 'nullable',
                'file',
                'mimes:pdf,docx,pptx',
                'max:51200',
            ],
        ]);
    }
}
