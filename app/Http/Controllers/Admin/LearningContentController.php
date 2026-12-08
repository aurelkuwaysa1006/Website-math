<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AcademicYear;
use App\Models\LearningContent;
use App\Models\Rombel;
use App\Services\LearningContentPreviewService;
use App\Services\PrivateFileStore;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class LearningContentController extends Controller
{
    public function __construct(
        private readonly PrivateFileStore $fileStore,
        private readonly LearningContentPreviewService $previewService,
    ) {}

    public function index(Request $request, string $type): View
    {
        $this->ensureAdminType($type);

        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
        ]);

        $contents = LearningContent::query()
            ->where('type', $type)
            ->when(
                $filters['q'] ?? null,
                fn ($query, $search) => $query->where('title', 'like', "%{$search}%"),
            )
            ->with(['academicYear', 'rombel'])
            ->latest()
            ->paginate(15)
            ->withQueryString();

        return view('admin.content.index', [
            'contents' => $contents,
            'type' => $type,
            'label' => $this->typeLabel($type),
        ]);
    }

    public function create(string $type): View
    {
        $this->ensureAdminType($type);

        return view('admin.content.form', [
            'content' => new LearningContent(['type' => $type]),
            'type' => $type,
            'label' => $this->typeLabel($type),
            'academicYears' => $this->academicYears(),
            'rombels' => $this->rombels(),
        ]);
    }

    public function store(Request $request, string $type): RedirectResponse
    {
        $this->ensureAdminType($type);
        $validated = $this->validateContent($request, $type, true);
        $this->validateGroup($validated);

        $attributes = [
            'type' => $type,
            'title' => $validated['title'],
            'description' => $validated['description'] ?? null,
            'category' => $validated['category'] ?? null,
            'academic_year_id' => $validated['academic_year_id'] ?? null,
            'rombel_id' => $validated['rombel_id'] ?? null,
        ];

        if ($type === 'kokurikuler_materi') {
            $attributes['external_url'] = $validated['external_url'];
        } else {
            $fileData = $this->fileStore->store($validated['file'], 'learning-content/'.$type);
            $answerKeyData = isset($validated['answer_key'])
                ? $this->fileStore->store($validated['answer_key'], 'answer-keys')
                : null;

            $attributes = [
                ...$attributes,
                ...$fileData,
                'answer_key_path' => $answerKeyData['file_path'] ?? null,
                'answer_key_original_file_name' => $answerKeyData['original_file_name'] ?? null,
            ];
        }

        LearningContent::query()->create($attributes);

        return to_route('admin.content.index', $type)
            ->with('status', $this->typeLabel($type).' berhasil ditambahkan.');
    }

    public function edit(string $type, LearningContent $content): View
    {
        $this->ensureContentType($content, $type);

        return view('admin.content.form', [
            'content' => $content,
            'type' => $type,
            'label' => $this->typeLabel($type),
            'academicYears' => $this->academicYears(),
            'rombels' => $this->rombels(),
        ]);
    }

    public function update(Request $request, string $type, LearningContent $content): RedirectResponse
    {
        $this->ensureContentType($content, $type);
        $validated = $this->validateContent($request, $type, false);
        $this->validateGroup($validated);

        $attributes = [
            'title' => $validated['title'],
            'description' => $validated['description'] ?? null,
            'category' => $validated['category'] ?? null,
            'academic_year_id' => $validated['academic_year_id'] ?? null,
            'rombel_id' => $validated['rombel_id'] ?? null,
            'external_url' => $validated['external_url'] ?? null,
        ];

        $oldFiles = [];

        if (isset($validated['file'])) {
            $oldFiles[] = $content->file_path;
            $attributes = [...$attributes, ...$this->fileStore->store($validated['file'], 'learning-content/'.$type)];
        }

        if (isset($validated['answer_key'])) {
            if ($content->answer_key_path !== null) {
                $oldFiles[] = $content->answer_key_path;
            }

            $answerKeyData = $this->fileStore->store($validated['answer_key'], 'answer-keys');
            $attributes['answer_key_path'] = $answerKeyData['file_path'];
            $attributes['answer_key_original_file_name'] = $answerKeyData['original_file_name'];
        } elseif (($validated['remove_answer_key'] ?? false) && $content->answer_key_path !== null) {
            $oldFiles[] = $content->answer_key_path;
            $attributes['answer_key_path'] = null;
            $attributes['answer_key_original_file_name'] = null;
        }

        $content->update($attributes);

        if (isset($validated['file'])) {
            $this->previewService->forget($content->id);
        }

        foreach ($oldFiles as $oldFile) {
            $this->fileStore->delete($oldFile);
        }

        return to_route('admin.content.index', $type)
            ->with('status', $this->typeLabel($type).' berhasil diperbarui.');
    }

    public function destroy(string $type, LearningContent $content): RedirectResponse
    {
        $this->ensureContentType($content, $type);

        if ($content->assignments()->exists()) {
            return back()->withErrors([
                'content' => 'Konten yang sudah dijadikan tugas tidak dapat dihapus.',
            ]);
        }

        $filePaths = [$content->file_path, $content->answer_key_path];
        $content->delete();
        $this->previewService->forget($content->id);

        foreach ($filePaths as $filePath) {
            $this->fileStore->delete($filePath);
        }

        return to_route('admin.content.index', $type)
            ->with('status', $this->typeLabel($type).' berhasil dihapus.');
    }

    public function answerKey(LearningContent $learningContent): StreamedResponse
    {
        abort_unless($learningContent->type === 'soal' && $learningContent->answer_key_path, 404);

        return $this->fileStore->download(
            $learningContent->answer_key_path,
            $learningContent->answer_key_original_file_name ?? 'kunci-jawaban',
        );
    }

    /**
     * @return array<string, mixed>
     */
    private function validateContent(Request $request, string $type, bool $isCreating): array
    {
        $isLinkOnly = $type === 'kokurikuler_materi';

        $fileRules = ['nullable', 'file', 'mimes:pdf,docx,pptx', 'max:51200'];

        if ($isCreating && ! $isLinkOnly) {
            $fileRules[0] = 'required';
        }

        return $request->validate([
            'title' => ['required', 'string', 'max:180'],
            'description' => ['nullable', 'string', 'max:10000'],
            'category' => ['nullable', 'string', 'max:120'],
            'academic_year_id' => [
                str_starts_with($type, 'kokurikuler_') ? 'nullable' : 'required',
                'integer',
                'exists:tahun_ajarans,id',
            ],
            'rombel_id' => ['nullable', 'integer', 'exists:rombels,id'],
            'file' => $isLinkOnly ? ['prohibited'] : $fileRules,
            'external_url' => $isLinkOnly
                ? ['required', 'url', 'max:2048']
                : ['prohibited'],
            'answer_key' => $type === 'soal'
                ? ['nullable', 'file', 'mimes:pdf,docx,pptx', 'max:51200']
                : ['prohibited'],
            'remove_answer_key' => $type === 'soal' ? ['nullable', 'boolean'] : ['prohibited'],
        ]);
    }

    /**
     * @param  array<string, mixed>  $validated
     */
    private function validateGroup(array $validated): void
    {
        if (empty($validated['rombel_id'])) {
            return;
        }

        $rombel = Rombel::query()->findOrFail($validated['rombel_id']);

        if (empty($validated['academic_year_id']) || $rombel->academic_year_id !== (int) $validated['academic_year_id']) {
            throw ValidationException::withMessages([
                'rombel_id' => 'Rombel harus berasal dari tahun ajaran yang dipilih.',
            ]);
        }
    }

    private function ensureAdminType(string $type): void
    {
        abort_unless(in_array($type, LearningContent::ADMIN_TYPES, true), 404);
    }

    private function ensureContentType(LearningContent $content, string $type): void
    {
        $this->ensureAdminType($type);
        abort_unless($content->type === $type, 404);
    }

    private function typeLabel(string $type): string
    {
        return match ($type) {
            'materi' => 'Materi',
            'lkpd' => 'LKPD',
            'soal' => 'Soal',
            'kokurikuler_materi' => 'Kokurikuler Materi',
            'kokurikuler_lkpd' => 'Kokurikuler LKPD',
            default => abort(404),
        };
    }

    private function academicYears()
    {
        return AcademicYear::query()->orderByDesc('name')->get();
    }

    private function rombels()
    {
        return Rombel::query()->with('academicYear')->orderBy('name')->get();
    }
}
