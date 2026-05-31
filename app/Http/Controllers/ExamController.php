<?php

namespace App\Http\Controllers;

use App\Models\Quiz;
use App\Services\AppCache;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ExamController extends Controller
{
    public function show(string $exam): View
    {
        abort_unless(array_key_exists($exam, Quiz::EXAMS), 404);

        return view('exams.show', [
            'exam' => $exam,
            'examLabel' => Quiz::EXAMS[$exam],
        ]);
    }

    public function previousYear(string $exam, Request $request): View
    {
        abort_unless(array_key_exists($exam, Quiz::EXAMS), 404);

        $quizzes = AppCache::remember(
            'previous_year',
            AppCache::examTags($exam),
            AppCache::TTL_EXAM_LIST,
            fn () => Quiz::query()
                ->where('exam', $exam)
                ->where('category', 'previous_year')
                ->withCount('questions')
                ->orderByDesc('year')
                ->orderBy('name')
                ->get()
        );

        return view('exams.previous-year', [
            'exam' => $exam,
            'examLabel' => Quiz::EXAMS[$exam],
            'quizzes' => $quizzes,
        ]);
    }
}
