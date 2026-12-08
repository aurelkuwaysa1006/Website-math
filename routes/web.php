<?php

use App\Http\Controllers\Admin\AcademicYearController;
use App\Http\Controllers\Admin\AssessmentController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\LearningContentController;
use App\Http\Controllers\Admin\RecapController;
use App\Http\Controllers\Admin\RombelController;
use App\Http\Controllers\Admin\VideoController;
use App\Http\Controllers\Auth\AdminLoginController;
use App\Http\Controllers\PublicFileController;
use App\Http\Controllers\StudentPortalController;
use Illuminate\Support\Facades\Route;

Route::get('/', [StudentPortalController::class, 'home'])->name('home');
Route::get('/materi', [StudentPortalController::class, 'materials'])->name('student.materials');
Route::redirect('/lkpd', '/tugas/lkpd')->name('student.worksheets');
Route::redirect('/soal', '/tugas/soal')->name('soal.index');
Route::get('/tugas', [StudentPortalController::class, 'assignments'])->name('student.assignments');
Route::get('/tugas/{type}', [StudentPortalController::class, 'assignmentContents'])
    ->whereIn('type', ['lkpd', 'soal'])
    ->name('student.assignments.contents');
Route::get('/penilaian', [StudentPortalController::class, 'assessments'])->name('student.assessments');
Route::get('/video', [StudentPortalController::class, 'videos'])->name('student.videos');
Route::get('/video/{video}', [StudentPortalController::class, 'videoShow'])
    ->name('student.videos.show');
Route::get('/video/{video}/putar', [StudentPortalController::class, 'videoStream'])
    ->name('student.videos.stream');
Route::get('/kokurikuler', [StudentPortalController::class, 'cocurricular'])->name('student.cocurricular');
Route::get('/berkas/{learningContent}/buka', [PublicFileController::class, 'preview'])
    ->name('student.files.preview');
Route::get('/berkas/{learningContent}', PublicFileController::class)->name('student.files.show');

Route::get('/admin/login', [AdminLoginController::class, 'create'])->name('login');
Route::post('/admin/login', [AdminLoginController::class, 'store'])
    ->middleware(['guest', 'throttle:5,1'])
    ->name('login.store');

Route::prefix('admin')
    ->name('admin.')
    ->middleware(['auth', 'admin'])
    ->group(function () {
        Route::get('/', DashboardController::class)->name('dashboard');
        Route::post('/logout', [AdminLoginController::class, 'destroy'])->name('logout');

        Route::get('/konten/{type}', [LearningContentController::class, 'index'])
            ->whereIn('type', ['materi', 'lkpd', 'soal', 'kokurikuler_materi', 'kokurikuler_lkpd'])
            ->name('content.index');
        Route::get('/konten/{type}/create', [LearningContentController::class, 'create'])
            ->whereIn('type', ['materi', 'lkpd', 'soal', 'kokurikuler_materi', 'kokurikuler_lkpd'])
            ->name('content.create');
        Route::post('/konten/{type}', [LearningContentController::class, 'store'])
            ->whereIn('type', ['materi', 'lkpd', 'soal', 'kokurikuler_materi', 'kokurikuler_lkpd'])
            ->name('content.store');
        Route::get('/konten/{type}/{content}/edit', [LearningContentController::class, 'edit'])
            ->whereIn('type', ['materi', 'lkpd', 'soal', 'kokurikuler_materi', 'kokurikuler_lkpd'])
            ->name('content.edit');
        Route::put('/konten/{type}/{content}', [LearningContentController::class, 'update'])
            ->whereIn('type', ['materi', 'lkpd', 'soal', 'kokurikuler_materi', 'kokurikuler_lkpd'])
            ->name('content.update');
        Route::delete('/konten/{type}/{content}', [LearningContentController::class, 'destroy'])
            ->whereIn('type', ['materi', 'lkpd', 'soal', 'kokurikuler_materi', 'kokurikuler_lkpd'])
            ->name('content.destroy');
        Route::get('/kunci-jawaban/{learningContent}', [LearningContentController::class, 'answerKey'])
            ->name('content.answer-key');

        Route::resource('penilaian', AssessmentController::class)
            ->except(['show'])
            ->parameters(['penilaian' => 'assessment']);
        Route::resource('tahun-ajaran', AcademicYearController::class)
            ->except(['show', 'destroy'])
            ->parameters(['tahun-ajaran' => 'academicYear'])
            ->names('academic-years');
        Route::patch('/tahun-ajaran/{academicYear}/arsip', [AcademicYearController::class, 'archive'])
            ->name('academic-years.archive');
        Route::patch('/tahun-ajaran/{academicYear}/pulihkan', [AcademicYearController::class, 'restore'])
            ->name('academic-years.restore');
        Route::resource('rombel', RombelController::class)
            ->except(['show'])
            ->parameters(['rombel' => 'rombel']);
        Route::get('/rekapan', [RecapController::class, 'index'])->name('recaps.index');
        Route::get('/rekapan/{academicYear}', [RecapController::class, 'show'])
            ->name('recaps.show');
        Route::put('/rekapan/{academicYear}/rombel/{rombel}', [RecapController::class, 'update'])
            ->name('recaps.update');

        Route::get('/video', [VideoController::class, 'index'])->name('videos.index');
        Route::post('/video', [VideoController::class, 'store'])->name('videos.store');
        Route::delete('/video/{video}', [VideoController::class, 'destroy'])
            ->name('videos.destroy');
    });
