<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'study_project_id',
    'parent_id',
    'quiz_id',
    'type',
    'name',
    'file_path',
    'original_filename',
    'mime_type',
    'file_size',
    'url',
])]
class StudyProjectItem extends Model
{
    public const string TYPE_FOLDER = 'folder';

    public const string TYPE_FILE = 'file';

    public const string TYPE_VIDEO_LINK = 'video_link';

    public const string TYPE_QUIZ = 'quiz';

    protected $casts = [
        'file_size' => 'integer',
    ];

    public function project(): BelongsTo
    {
        return $this->belongsTo(StudyProject::class, 'study_project_id');
    }

    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    public function children(): HasMany
    {
        return $this->hasMany(self::class, 'parent_id')->orderBy('type')->orderBy('name');
    }

    public function quiz(): BelongsTo
    {
        return $this->belongsTo(Quiz::class);
    }

    public function isFolder(): bool
    {
        return $this->type === self::TYPE_FOLDER;
    }

    public function isFile(): bool
    {
        return $this->type === self::TYPE_FILE;
    }
}
