<?php

namespace Tests\Feature;

use App\Models\AcademicYear;
use App\Models\LearningContent;
use App\Models\Rombel;
use App\Models\StudentEnrollment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AdminWorkflowTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_pages_require_a_signed_in_admin(): void
    {
        $this->get(route('admin.dashboard'))->assertRedirect(route('login'));
        $this->get(route('admin.recaps.index'))->assertRedirect(route('login'));
        $this->get(route('login'))->assertOk()->assertSee('Masuk ke Panel Guru');
    }

    public function test_authenticated_admin_visiting_login_is_redirected_to_dashboard(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);

        $this->actingAs($admin)
            ->get(route('login'))
            ->assertRedirect(route('admin.dashboard'));
    }

    public function test_admin_dashboard_lists_and_forms_render(): void
    {
        $this->actingAs(User::factory()->create(['is_admin' => true]));

        $routes = [
            ['admin.dashboard', []],
            ['admin.content.index', ['type' => 'materi']],
            ['admin.content.create', ['type' => 'materi']],
            ['admin.penilaian.index', []],
            ['admin.penilaian.create', []],
            ['admin.academic-years.index', []],
            ['admin.academic-years.create', []],
            ['admin.rombel.index', []],
            ['admin.rombel.create', []],
            ['admin.recaps.index', []],
        ];

        foreach ($routes as [$routeName, $parameters]) {
            $this->get(route($routeName, $parameters))->assertOk();
        }
    }

    public function test_only_an_admin_account_can_sign_in_to_the_panel(): void
    {
        User::factory()->create([
            'email' => 'student@example.test',
            'password' => 'long-enough-password',
            'is_admin' => false,
        ]);

        $this->post(route('login.store'), [
            'email' => 'student@example.test',
            'password' => 'long-enough-password',
        ])->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_admin_can_sign_in_and_upload_public_learning_content(): void
    {
        Storage::fake('local');
        $admin = User::factory()->create([
            'email' => 'irma@example.test',
            'password' => 'long-enough-password',
            'is_admin' => true,
        ]);

        $this->post(route('login.store'), [
            'email' => $admin->email,
            'password' => 'long-enough-password',
        ])->assertRedirect(route('admin.dashboard'));

        $this->assertAuthenticatedAs($admin);

        $academicYear = AcademicYear::factory()->create();

        $this->post(route('admin.content.store', 'materi'), [
            'title' => 'Materi fungsi',
            'description' => 'Materi untuk pembelajaran.',
            'category' => 'Fungsi',
            'academic_year_id' => $academicYear->id,
            'file' => UploadedFile::fake()->create('materi-fungsi.pdf', 128, 'application/pdf'),
        ])->assertRedirect(route('admin.content.index', 'materi'));

        $content = LearningContent::query()->where('title', 'Materi fungsi')->firstOrFail();
        Storage::disk('local')->assertExists($content->file_path);
        $this->assertDatabaseHas('learning_contents', [
            'id' => $content->id,
            'type' => 'materi',
            'category' => 'Fungsi',
        ]);

        $this->get(route('admin.content.index', 'materi'))
            ->assertOk()
            ->assertSee('Materi fungsi');
    }

    public function test_creating_a_new_academic_year_archives_the_previous_active_year(): void
    {
        $previousYear = AcademicYear::factory()->create(['name' => '2025/2026']);
        $this->actingAs(User::factory()->create(['is_admin' => true]));

        $response = $this->followingRedirects()->post(route('admin.academic-years.store'), [
            'name' => '2026/2027',
            'google_sheet_url' => 'https://docs.google.com/spreadsheets/d/example',
        ])->assertOk()
            ->assertSee('Tahun ajaran berhasil ditambahkan.');

        $this->assertSame(1, substr_count($response->getContent(), 'Tahun ajaran berhasil ditambahkan.'));
        $this->assertTrue($previousYear->fresh()->is_archived);
        $this->assertDatabaseHas('tahun_ajarans', [
            'name' => '2026/2027',
            'is_archived' => false,
        ]);
    }

    public function test_restoring_an_archived_academic_year_activates_it_and_archives_the_current_active_year(): void
    {
        $archivedYear = AcademicYear::factory()->create(['name' => '2025/2026', 'is_archived' => true]);
        $activeYear = AcademicYear::factory()->create(['name' => '2026/2027', 'is_archived' => false]);
        $this->actingAs(User::factory()->create(['is_admin' => true]));

        $this->followingRedirects()
            ->patch(route('admin.academic-years.restore', $archivedYear))
            ->assertOk()
            ->assertSee('Tahun ajaran dipulihkan menjadi aktif.');

        $this->assertFalse($archivedYear->fresh()->is_archived);
        $this->assertTrue($activeYear->fresh()->is_archived);
    }

    public function test_admin_task_management_routes_are_removed(): void
    {
        $this->actingAs(User::factory()->create(['is_admin' => true]));

        $this->get('/admin/tugas')->assertNotFound();
        $this->get('/admin/tugas/create')->assertNotFound();
    }

    public function test_uploads_over_50_megabytes_are_rejected(): void
    {
        Storage::fake('local');
        $this->actingAs(User::factory()->create(['is_admin' => true]));

        $this->post(route('admin.content.store', 'materi'), [
            'title' => 'Berkas terlalu besar',
            'file' => UploadedFile::fake()->create('besar.pdf', 51201, 'application/pdf'),
        ])->assertSessionHasErrors('file');

        $this->assertDatabaseCount('learning_contents', 0);
    }

    public function test_validation_feedback_is_in_indonesian(): void
    {
        Storage::fake('local');
        app()->setLocale('id');
        $this->actingAs(User::factory()->create(['is_admin' => true]));

        $response = $this->from(route('admin.content.create', 'materi'))
            ->followingRedirects()
            ->post(route('admin.content.store', 'materi'), [
                'title' => '',
                'file' => UploadedFile::fake()->create('materi.pdf', 128, 'application/pdf'),
            ])
            ->assertOk()
            ->assertSee('judul wajib diisi.');

        $this->assertSame(1, substr_count($response->getContent(), 'class="notice notice--error"'));
    }

    public function test_admin_manages_recap_links_per_rombel(): void
    {
        $academicYear = AcademicYear::factory()->create();
        $rombel = Rombel::factory()->create(['academic_year_id' => $academicYear->id]);
        $this->actingAs(User::factory()->create(['is_admin' => true]));

        $this->get(route('admin.recaps.index'))
            ->assertOk()
            ->assertSee($academicYear->name);

        $this->get(route('admin.recaps.show', $academicYear))
            ->assertOk()
            ->assertSee($rombel->name);

        $this->put(route('admin.recaps.update', [$academicYear, $rombel]), [
            'google_sheet_url' => 'https://docs.google.com/spreadsheets/d/example',
        ])->assertRedirect(route('admin.recaps.show', $academicYear));

        $this->assertDatabaseHas('rombels', [
            'id' => $rombel->id,
            'google_sheet_url' => 'https://docs.google.com/spreadsheets/d/example',
        ]);

        $this->get(route('admin.recaps.show', $academicYear))
            ->assertOk()
            ->assertSee('https://docs.google.com/spreadsheets/d/example');
    }

    public function test_admin_can_delete_a_rombel_that_has_students(): void
    {
        $academicYear = AcademicYear::factory()->create();
        $rombel = Rombel::factory()->create(['academic_year_id' => $academicYear->id]);
        StudentEnrollment::factory()->create([
            'academic_year_id' => $academicYear->id,
            'rombel_id' => $rombel->id,
        ]);
        $this->actingAs(User::factory()->create(['is_admin' => true]));

        $this->delete(route('admin.rombel.destroy', $rombel))
            ->assertRedirect(route('admin.rombel.index'))
            ->assertSessionHas('status', 'Rombel berhasil dihapus.');

        $this->assertDatabaseMissing('rombels', ['id' => $rombel->id]);
        $this->assertDatabaseMissing('student_enrollments', ['rombel_id' => $rombel->id]);
    }

    public function test_rombel_deletion_is_blocked_while_it_still_has_contents(): void
    {
        $rombel = Rombel::factory()->create();
        LearningContent::factory()->create([
            'rombel_id' => $rombel->id,
        ]);
        $this->actingAs(User::factory()->create(['is_admin' => true]));

        $this->delete(route('admin.rombel.destroy', $rombel))
            ->assertSessionHasErrors('rombel');

        $this->assertDatabaseHas('rombels', ['id' => $rombel->id]);
    }

    public function test_admin_manages_kokurikuler_contents(): void
    {
        Storage::fake('local');
        $this->actingAs(User::factory()->create(['is_admin' => true]));

        $this->get(route('admin.content.index', 'kokurikuler_materi'))->assertOk();
        $this->get(route('admin.content.index', 'kokurikuler_lkpd'))->assertOk();

        $this->post(route('admin.content.store', 'kokurikuler_materi'), [
            'title' => 'Kokurikuler angklung',
            'description' => 'Materi kegiatan kokurikuler.',
        ])->assertSessionHasErrors('external_url');

        $this->post(route('admin.content.store', 'kokurikuler_materi'), [
            'title' => 'Kokurikuler angklung',
            'description' => 'Materi kegiatan kokurikuler.',
            'external_url' => 'https://drive.google.com/drive/folders/angklung',
        ])->assertRedirect(route('admin.content.index', 'kokurikuler_materi'))
            ->assertSessionHas('status', 'Kokurikuler Materi berhasil ditambahkan.');

        $this->assertDatabaseHas('learning_contents', [
            'title' => 'Kokurikuler angklung',
            'type' => 'kokurikuler_materi',
            'external_url' => 'https://drive.google.com/drive/folders/angklung',
            'file_path' => null,
        ]);

        $this->get(route('admin.content.index', 'kokurikuler_materi'))
            ->assertOk()
            ->assertSee('Buka Drive')
            ->assertSee('Kokurikuler angklung');

        $this->get('/kokurikuler')
            ->assertOk()
            ->assertSee('Kokurikuler angklung')
            ->assertSee('https://drive.google.com/drive/folders/angklung', false)
            ->assertSee('Buka di Google Drive');
    }

    public function test_answer_keys_are_only_downloadable_from_the_admin_area(): void
    {
        Storage::fake('local');
        $content = LearningContent::factory()->create([
            'type' => 'soal',
            'answer_key_path' => 'answer-keys/key.pdf',
            'answer_key_original_file_name' => 'kunci.pdf',
        ]);
        Storage::disk('local')->put('answer-keys/key.pdf', 'private answer');

        $this->get(route('admin.content.answer-key', $content))
            ->assertRedirect(route('login'));

        $admin = User::factory()->create(['is_admin' => true]);
        $this->actingAs($admin)
            ->get(route('admin.content.answer-key', $content))
            ->assertOk();
    }
}
