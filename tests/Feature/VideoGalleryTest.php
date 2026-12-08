<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\Video;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class VideoGalleryTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_upload_a_video_for_the_student_gallery(): void
    {
        Storage::fake('local');
        $this->actingAs(User::factory()->create(['is_admin' => true]));

        $this->post(route('admin.videos.store'), [
            'title' => 'Pengenalan Bilangan Bulat',
            'description' => 'Video pengantar bab bilangan bulat.',
            'file' => UploadedFile::fake()->create('pengantar.mp4', 128, 'video/mp4'),
        ])->assertRedirect(route('admin.videos.index'))
            ->assertSessionHas('status');

        $video = Video::query()->firstOrFail();
        $this->assertSame('Pengenalan Bilangan Bulat', $video->title);
        Storage::disk('local')->assertExists($video->file_path);
    }

    public function test_students_can_watch_uploaded_videos_without_login(): void
    {
        Storage::fake('local');
        $video = Video::factory()->create([
            'title' => 'Video Perbandingan Senilai',
        ]);
        Storage::disk('local')->put($video->file_path, 'isi-video');

        $this->get(route('student.videos'))
            ->assertOk()
            ->assertSee('Video Perbandingan Senilai')
            ->assertSee('Tonton video');

        $this->get(route('student.videos.show', $video))
            ->assertOk()
            ->assertSee(route('student.videos.stream', $video), false);

        $this->get(route('student.videos.stream', $video))
            ->assertOk()
            ->assertHeader('content-type', 'video/mp4');
    }

    public function test_video_upload_rejects_non_video_files(): void
    {
        Storage::fake('local');
        $this->actingAs(User::factory()->create(['is_admin' => true]));

        $this->post(route('admin.videos.store'), [
            'title' => 'Dokumen biasa',
            'file' => UploadedFile::fake()->create('catatan.pdf', 128, 'application/pdf'),
        ])->assertSessionHasErrors('file');

        $this->assertDatabaseCount('videos', 0);
    }

    public function test_admin_can_delete_an_uploaded_video_and_its_file(): void
    {
        Storage::fake('local');
        $video = Video::factory()->create();
        Storage::disk('local')->put($video->file_path, 'isi-video');
        $this->actingAs(User::factory()->create(['is_admin' => true]));

        $this->delete(route('admin.videos.destroy', $video))
            ->assertRedirect(route('admin.videos.index'));

        $this->assertDatabaseCount('videos', 0);
        Storage::disk('local')->assertMissing($video->file_path);
    }
}
