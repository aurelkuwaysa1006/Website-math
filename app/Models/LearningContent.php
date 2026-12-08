<?php

namespace App\Models;

use Database\Factories\LearningContentFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'type',
    'title',
    'description',
    'category',
    'academic_year_id',
    'rombel_id',
    'external_url',
    'file_path',
    'original_file_name',
    'mime_type',
    'file_size',
    'answer_key_path',
    'answer_key_original_file_name',
])]
class LearningContent extends Model
{
    /** @use HasFactory<LearningContentFactory> */
    use HasFactory;

    private const PREVIEWABLE_MIME_TYPES = [
        'pdf' => 'application/pdf',
        'docx' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
        'pptx' => 'application/vnd.openxmlformats-officedocument.presentationml.presentation',
    ];

    public const TYPES = [
        'materi',
        'lkpd',
        'soal',
        'kokurikuler_materi',
        'kokurikuler_lkpd',
    ];

    public const ADMIN_TYPES = ['materi', 'lkpd', 'soal', 'kokurikuler_materi', 'kokurikuler_lkpd'];

    public function academicYear(): BelongsTo
    {
        return $this->belongsTo(AcademicYear::class);
    }

    public function rombel(): BelongsTo
    {
        return $this->belongsTo(Rombel::class);
    }

    public function assignments(): HasMany
    {
        return $this->hasMany(Assignment::class);
    }

    public function supportsPreview(): bool
    {
        if ($this->external_url !== null) {
            return false;
        }

        $extension = strtolower(pathinfo((string) $this->original_file_name, PATHINFO_EXTENSION));

        return (self::PREVIEWABLE_MIME_TYPES[$extension] ?? null) === $this->mime_type;
    }
}
