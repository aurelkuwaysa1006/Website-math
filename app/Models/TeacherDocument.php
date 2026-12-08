<?php

namespace App\Models;

use Database\Factories\TeacherDocumentFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'title',
    'category',
    'academic_year_id',
    'file_path',
    'original_file_name',
    'mime_type',
    'file_size',
])]
class TeacherDocument extends Model
{
    /** @use HasFactory<TeacherDocumentFactory> */
    use HasFactory;

    public function academicYear(): BelongsTo
    {
        return $this->belongsTo(AcademicYear::class);
    }
}
