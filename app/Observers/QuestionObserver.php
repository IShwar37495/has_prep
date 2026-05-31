<?php

namespace App\Observers;

use App\Models\Question;
use App\Services\AppCache;

class QuestionObserver
{
    public function saved(Question $question): void
    {
        AppCache::flushQuiz($question->quiz_id);
    }

    public function deleted(Question $question): void
    {
        AppCache::flushQuiz($question->quiz_id);
    }
}
