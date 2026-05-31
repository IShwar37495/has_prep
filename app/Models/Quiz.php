<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['name', 'slug', 'description', 'exam', 'category', 'subject', 'year'])]
class Quiz extends Model
{
    public const array EXAMS = [
        'upsc' => 'UPSC',
        'has' => 'HAS',
    ];

    public const array CATEGORIES = [
        'subject_wise' => 'Subject-wise',
        'mock_test' => 'Mock Test',
        'previous_year' => 'Previous Year Paper',
    ];

    protected $casts = [
        'year' => 'integer',
    ];

    public function questions(): HasMany
    {
        return $this->hasMany(Question::class)->orderBy('number');
    }

    public function attempts(): HasMany
    {
        return $this->hasMany(QuizAttempt::class);
    }
}
