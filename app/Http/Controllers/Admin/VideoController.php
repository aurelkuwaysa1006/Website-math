<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Video;
use App\Services\PrivateFileStore;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class VideoController extends Controller
{
    public function __construct(private PrivateFileStore $fileStore) {}

    public function index(): View
    {
        return view('admin.videos.index', [
            'videos' => Video::query()->latest()->paginate(12),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:180'],
            'description' => ['nullable', 'string', 'max:1000'],
            'file' => ['required', 'file', 'mimes:mp4,webm,ogg,mov', 'max:51200'],
        ]);

        $fileData = $this->fileStore->store($validated['file'], 'videos');

        Video::query()->create([
            'title' => $validated['title'],
            'description' => $validated['description'] ?? null,
        ] + $fileData);

        return to_route('admin.videos.index')
            ->with('status', 'Video berhasil diunggah dan tampil di halaman Video siswa.');
    }

    public function destroy(Video $video): RedirectResponse
    {
        $this->fileStore->delete($video->file_path);
        $video->delete();

        return to_route('admin.videos.index')
            ->with('status', 'Video berhasil dihapus.');
    }
}
