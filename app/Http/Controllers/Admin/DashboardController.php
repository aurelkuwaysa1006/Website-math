<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AcademicYear;
use App\Models\Assessment;
use App\Models\LearningContent;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(): View
    {
        return view('admin.dashboard', [
            'contentCount' => LearningContent::query()
                ->whereIn('type', LearningContent::ADMIN_TYPES)
                ->count(),
            'assessmentCount' => Assessment::query()->count(),
            'activeYear' => AcademicYear::query()->where('is_archived', false)->latest()->first(),
            'latestContents' => LearningContent::query()
                ->whereIn('type', LearningContent::ADMIN_TYPES)
                ->latest()
                ->take(5)
                ->get(),
        ]);
    }
}
