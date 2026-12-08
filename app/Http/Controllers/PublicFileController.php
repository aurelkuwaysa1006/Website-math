<?php

namespace App\Http\Controllers;

use App\Models\LearningContent;
use App\Services\LearningContentPreviewService;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PublicFileController extends Controller
{
    public function __invoke(LearningContent $learningContent): StreamedResponse
    {
        abort_unless(in_array($learningContent->type, LearningContent::TYPES, true), 404);
        abort_if($learningContent->file_path === null, 404);
        abort_unless(Storage::disk('local')->exists($learningContent->file_path), 404);

        return Storage::disk('local')->download(
            $learningContent->file_path,
            $learningContent->original_file_name,
        );
    }

    public function preview(
        LearningContent $learningContent,
        LearningContentPreviewService $previewService,
    ): StreamedResponse {
        abort_unless(in_array($learningContent->type, LearningContent::TYPES, true), 404);
        abort_unless($learningContent->supportsPreview(), 404);

        return $previewService->response($learningContent);
    }
}
