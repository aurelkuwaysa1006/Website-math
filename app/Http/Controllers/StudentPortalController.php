<?php

namespace App\Http\Controllers;

use App\Models\Assessment;
use App\Models\LearningContent;
use App\Models\Video;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class StudentPortalController extends Controller
{
    public function home(): View
    {
        $featuredContent = LearningContent::query()
            ->where('type', 'materi')
            ->latest()
            ->take(3)
            ->get();

        return view('student.home', [
            'featuredContent' => $featuredContent,
        ]);
    }

    public function materials(Request $request): View
    {
        return $this->contentIndex($request, ['materi'], 'Materi');
    }

    public function cocurricular(Request $request): View
    {
        return $this->contentIndex(
            $request,
            ['kokurikuler_materi', 'kokurikuler_lkpd'],
            'Kokurikuler',
        );
    }

    public function videos(): View
    {
        $videos = Video::query()->latest()->paginate(12);

        return view('student.videos', [
            'videos' => $videos,
        ]);
    }

    public function videoShow(Video $video): View
    {
        return view('student.video-show', [
            'video' => $video,
        ]);
    }

    public function videoStream(Video $video): StreamedResponse
    {
        abort_unless(Storage::disk('local')->exists($video->file_path), 404);

        return Storage::disk('local')->response($video->file_path, $video->original_file_name);
    }

    public function assignments(Request $request): View
    {
        return view('student.assignments');
    }

    public function assignmentContents(Request $request, string $type): View
    {
        return $this->contentIndex($request, [$type], $type === 'lkpd' ? 'LKPD' : 'Soal');
    }

    public function assessments(Request $request): View
    {
        $filters = $request->validate([
            'type' => ['nullable', 'in:remedial,diagnostic,quiz'],
        ]);

        $assessments = Assessment::query()
            ->when($filters['type'] ?? null, fn ($query, $type) => $query->where('type', $type))
            ->orderBy('opens_at')
            ->paginate(12)
            ->withQueryString();

        return view('student.assessments', compact('assessments'));
    }

    /**
     * @param  array<int, string>  $types
     */
    private function contentIndex(Request $request, array $types, string $title): View
    {
        $isCocurricular = $title === 'Kokurikuler';

        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'category' => ['nullable', 'string', 'max:120'],
        ]);

        $contents = LearningContent::query()
            ->whereIn('type', $types)
            ->when(
                $filters['q'] ?? null,
                fn ($query, $search) => $query->where('title', 'like', "%{$search}%"),
            )
            ->when(
                $filters['category'] ?? null,
                fn ($query, $category) => $query->where('category', $category),
            )
            ->when(! $isCocurricular, fn ($query) => $query->with(['academicYear', 'rombel']))
            ->latest()
            ->paginate(12)
            ->withQueryString();

        return view('student.content-index', [
            'contents' => $contents,
            'title' => $title,
            'filters' => $filters,
            'categories' => LearningContent::query()
                ->whereIn('type', $types)
                ->whereNotNull('category')
                ->distinct()
                ->orderBy('category')
                ->pluck('category'),
        ]);
    }
}
