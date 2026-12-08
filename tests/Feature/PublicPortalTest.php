<?php

namespace Tests\Feature;

use App\Models\AcademicYear;
use App\Models\Assessment;
use App\Models\LearningContent;
use App\Models\Rombel;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Process\PendingProcess;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\TestCase;

class PublicPortalTest extends TestCase
{
    use RefreshDatabase;

    public function test_student_pages_are_public_and_render_without_login(): void
    {
        $home = $this->get(route('home'));
        $home
            ->assertOk()
            ->assertSee('Belajar matematika')
            ->assertSee('Jelajahi materi')
            ->assertSee('data-hero-carousel', false)
            ->assertSee('data-hero-next', false)
            ->assertSee('Sorotan 3 dari 3')
            ->assertSee('class="student-menu-toggle"', false)
            ->assertSee('aria-controls="student-nav"', false)
            ->assertSee('href="'.route('login').'"', false)
            ->assertDontSee('Jadwal aktif')
            ->assertDontSee('Penilaian tersedia')
            ->assertDontSee('Lihat penilaian')
            ->assertDontSee('Rekapan Nilai');

        $this->assertSame(1, substr_count($home->getContent(), 'href="'.route('login').'"'));

        $studentNavigation = Str::between(
            $home->getContent(),
            '<nav class="student-nav" aria-label="Navigasi siswa" id="student-nav">',
            '</nav>',
        );
        $this->assertStringContainsString('Tugas', $studentNavigation);
        $this->assertStringNotContainsString('LKPD', $studentNavigation);
        $this->assertStringNotContainsString('Soal', $studentNavigation);
        $this->assertStringContainsString('Penilaian', $studentNavigation);

        foreach ([
            'student.materials',
            'student.assignments',
            'student.assessments',
            'student.cocurricular',
        ] as $routeName) {
            $this->get(route($routeName))->assertOk();
        }

        $this->assertGuest();
    }

    public function test_lkpd_and_question_routes_redirect_to_their_task_categories(): void
    {
        $this->get(route('student.worksheets'))
            ->assertRedirect(route('student.assignments.contents', 'lkpd'));
        $this->get(route('soal.index'))
            ->assertRedirect(route('student.assignments.contents', 'soal'));
    }

    public function test_tasks_page_has_separate_lkpd_and_question_cards(): void
    {
        $this->get(route('student.assignments'))
            ->assertOk()
            ->assertSee('LKPD')
            ->assertSee('Soal')
            ->assertSee(route('student.assignments.contents', 'lkpd'), false)
            ->assertSee(route('student.assignments.contents', 'soal'), false);
    }

    public function test_task_category_pages_show_only_the_selected_content_type(): void
    {
        LearningContent::factory()->create([
            'type' => 'lkpd',
            'title' => 'LKPD Persamaan Linear',
        ]);
        LearningContent::factory()->create([
            'type' => 'soal',
            'title' => 'Latihan Persamaan Linear',
        ]);
        LearningContent::factory()->create([
            'type' => 'materi',
            'title' => 'Materi yang tetap terpisah',
        ]);

        $this->get(route('student.assignments.contents', 'lkpd'))
            ->assertOk()
            ->assertSee('LKPD Persamaan Linear')
            ->assertDontSee('Latihan Persamaan Linear')
            ->assertSee('LKPD')
            ->assertDontSee('Materi yang tetap terpisah');

        $this->get(route('student.assignments.contents', 'soal'))
            ->assertOk()
            ->assertSee('Latihan Persamaan Linear')
            ->assertDontSee('LKPD Persamaan Linear')
            ->assertSee('SOAL')
            ->assertDontSee('Materi yang tetap terpisah');
    }

    public function test_assessment_availability_observes_its_open_and_close_schedule(): void
    {
        Assessment::factory()->create([
            'title' => 'Kuis yang sudah ditutup',
            'opens_at' => now()->subDays(2),
            'closes_at' => now()->subDay(),
        ]);

        $this->get(route('student.assessments'))
            ->assertOk()
            ->assertSee('Kuis yang sudah ditutup')
            ->assertSee('Penilaian ditutup')
            ->assertDontSee('Mulai penilaian');
    }

    public function test_cocurricular_page_hides_its_filter_controls(): void
    {
        $this->get(route('student.cocurricular'))
            ->assertOk()
            ->assertDontSee('name="q"', false)
            ->assertDontSee('class="filter-panel"', false)
            ->assertDontSee('Terapkan');

        $this->get(route('student.materials'))
            ->assertOk()
            ->assertSee('name="q"', false);
    }

    public function test_cocurricular_content_is_general_and_not_limited_to_a_year_or_rombel(): void
    {
        $contentYear = AcademicYear::factory()->create(['name' => '2025/2026']);
        $contentRombel = Rombel::factory()->create([
            'academic_year_id' => $contentYear->id,
            'name' => 'PPLG X-1',
        ]);
        $filterYear = AcademicYear::factory()->create(['name' => '2026/2027']);
        $filterRombel = Rombel::factory()->create([
            'academic_year_id' => $filterYear->id,
            'name' => 'PPLG X-2',
        ]);
        LearningContent::factory()->create([
            'type' => 'kokurikuler_materi',
            'title' => 'Kegiatan kokurikuler umum',
            'academic_year_id' => $contentYear->id,
            'rombel_id' => $contentRombel->id,
        ]);

        $this->get(route('student.cocurricular', [
            'academic_year_id' => $filterYear->id,
            'rombel_id' => $filterRombel->id,
        ]))
            ->assertOk()
            ->assertSee('Kegiatan kokurikuler umum')
            ->assertDontSee('name="academic_year_id"', false)
            ->assertDontSee('name="rombel_id"', false)
            ->assertDontSee('2025/2026')
            ->assertDontSee('PPLG X-1');
    }

    public function test_students_can_download_primary_content_without_exposing_its_answer_key(): void
    {
        Storage::fake('local');
        $content = LearningContent::factory()->create([
            'type' => 'soal',
            'file_path' => 'learning-content/soal/latihan.pdf',
            'answer_key_path' => 'answer-keys/latihan-key.pdf',
            'answer_key_original_file_name' => 'kunci-jawaban.pdf',
        ]);
        Storage::disk('local')->put($content->file_path, 'question file');
        Storage::disk('local')->put($content->answer_key_path, 'private answer');

        $download = $this->get(route('student.files.show', $content))->assertOk();
        $this->assertStringContainsString('attachment', $download->headers->get('Content-Disposition'));
        $this->get(route('student.assignments.contents', 'soal'))
            ->assertOk()
            ->assertDontSee('kunci-jawaban.pdf');
    }

    public function test_students_can_preview_pdf_and_office_content_inline_and_still_download_them(): void
    {
        Storage::fake('local');
        $pdf = LearningContent::factory()->create([
            'file_path' => 'learning-content/materi/rumus.pdf',
            'original_file_name' => 'rumus.pdf',
            'mime_type' => 'application/pdf',
        ]);
        Storage::disk('local')->put($pdf->file_path, 'pdf contents');

        $response = $this->get(route('student.files.preview', $pdf))->assertOk();
        $this->assertStringContainsString('inline', $response->headers->get('Content-Disposition'));
        $response->assertHeader('Content-Type', 'application/pdf');
        $response->assertHeader('X-Content-Type-Options', 'nosniff');

        $document = LearningContent::factory()->create([
            'file_path' => 'learning-content/materi/catatan.pptx',
            'original_file_name' => 'catatan.pptx',
            'mime_type' => 'application/vnd.openxmlformats-officedocument.presentationml.presentation',
        ]);
        Storage::disk('local')->put($document->file_path, 'document contents');
        $conversionRuns = 0;
        Process::fake(function (PendingProcess $process) use (&$conversionRuns): int {
            $command = $process->command;
            $this->assertIsArray($command);
            $outputOption = array_search('--outdir', $command, true);
            $this->assertIsInt($outputOption);

            $outputPath = $command[$outputOption + 1].DIRECTORY_SEPARATOR.'source.pdf';
            $this->assertNotFalse(file_put_contents($outputPath, '%PDF-1.4 preview'));
            $conversionRuns++;

            return 0;
        });

        $this->get(route('student.materials'))
            ->assertOk()
            ->assertSee(route('student.files.preview', $pdf), false)
            ->assertSee(route('student.files.preview', $document), false)
            ->assertSee(route('student.files.show', $pdf), false)
            ->assertSee(route('student.files.show', $document), false)
            ->assertSee('target="_blank" rel="noopener"', false);

        $this->get(route('home'))
            ->assertOk()
            ->assertSee(route('student.files.preview', $pdf), false)
            ->assertSee(route('student.files.preview', $document), false);

        $officePreview = $this->get(route('student.files.preview', $document))->assertOk();
        $this->assertStringContainsString('inline', $officePreview->headers->get('Content-Disposition'));
        $officePreview->assertHeader('Content-Type', 'application/pdf');
        $this->assertSame('%PDF-1.4 preview', $officePreview->streamedContent());
        $this->assertSame(1, $conversionRuns);
        $this->assertCount(1, Storage::disk('local')->files('document-previews/'.$document->id));

        $this->get(route('student.files.preview', $document))
            ->assertOk()
            ->streamedContent();
        $this->assertSame(1, $conversionRuns);
    }
}
