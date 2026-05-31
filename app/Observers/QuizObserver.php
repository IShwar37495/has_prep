<?php

namespace App\Observers;

use App\Models\Quiz;
use App\Services\AppCache;

class QuizObserver
{
    public function saved(Quiz $quiz): void
    {
        AppCache::flushQuiz($quiz->id);

        if ($quiz->exam) {
            AppCache::flushExam($quiz->exam);
        }
    }

    public function deleted(Quiz $quiz): void
    {
        AppCache::flushQuiz($quiz->id);

        if ($quiz->exam) {
            AppCache::flushExam($quiz->exam);
        }
    }
}
