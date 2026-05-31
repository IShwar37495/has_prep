<?php

namespace App\Http\Controllers;

use App\Models\Question;
use App\Models\Quiz;
use App\Models\QuizAttempt;
use App\Services\AppCache;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class QuizAttemptController extends Controller
{
    public function store(Quiz $quiz, Request $request): RedirectResponse
    {
        $quiz->loadCount('questions');

        abort_if($quiz->questions_count === 0, 422, 'This quiz has no questions yet.');

        $attempt = QuizAttempt::create([
            'user_id' => $request->user()->id,
            'quiz_id' => $quiz->id,
            'total_questions' => $quiz->questions_count,
            'started_at' => now(),
        ]);

        return redirect()->route('attempts.show', $attempt);
    }

    public function show(QuizAttempt $attempt, Request $request): View|RedirectResponse
    {
        $this->authorizeAttempt($attempt, $request);

        if ($attempt->isCompleted()) {
            return redirect()->route('attempts.result', $attempt);
        }

        $attempt->load('quiz:id,name');

        $questions = $this->cachedQuizQuestions($attempt->quiz_id, forAttempt: true);

        return view('attempts.show', [
            'attempt' => $attempt,
            'quiz' => $attempt->quiz,
            'questions' => $questions,
        ]);
    }

    public function submit(QuizAttempt $attempt, Request $request): RedirectResponse
    {
        $this->authorizeAttempt($attempt, $request);

        if ($attempt->isCompleted()) {
            return redirect()->route('attempts.result', $attempt);
        }

        $attempt->load('quiz.questions');
        $questions = $attempt->quiz->questions->keyBy('id');

        $data = $request->validate([
            'answers' => ['required', 'array'],
            'answers.*' => ['nullable', 'integer', 'min:1'],
        ]);

        // Filter out null answers
        $data['answers'] = array_filter($data['answers'], fn ($answer) => $answer !== null);

        foreach ($data['answers'] as $questionId => $selected) {
            if (! $questions->has((int) $questionId)) {
                abort(422, 'Unknown question in submission.');
            }
        }

        DB::transaction(function () use ($attempt, $data, $questions) {
            $score = 0;
            $rows = [];

            foreach ($data['answers'] as $questionId => $selected) {
                $question = $questions[(int) $questionId];
                $selected = (int) $selected;
                $isCorrect = $selected === (int) $question->correct_option;
                $score += $isCorrect ? 1 : 0;

                $rows[] = [
                    'question_id' => $question->id,
                    'selected_option' => $selected,
                    'is_correct' => $isCorrect,
                ];
            }

            $attempt->answers()->createMany($rows);

            $attempt->update([
                'score' => $score,
                'completed_at' => now(),
            ]);
        });

        return redirect()->route('attempts.result', $attempt);
    }

    public function result(QuizAttempt $attempt, Request $request): View|RedirectResponse
    {
        $this->authorizeAttempt($attempt, $request);

        if (! $attempt->isCompleted()) {
            return redirect()->route('attempts.show', $attempt);
        }

        $attempt->load(['quiz:id,name', 'answers']);
        $answersByQuestion = $attempt->answers->keyBy('question_id');

        $questions = $this->cachedQuizQuestions($attempt->quiz_id, forAttempt: false);

        return view('attempts.result', [
            'attempt' => $attempt,
            'quiz' => $attempt->quiz,
            'questions' => $questions,
            'answersByQuestion' => $answersByQuestion,
        ]);
    }

    private function authorizeAttempt(QuizAttempt $attempt, Request $request): void
    {
        abort_unless($attempt->user_id === $request->user()->id, 403);
    }

    /**
     * @return \Illuminate\Database\Eloquent\Collection<int, Question>
     */
    private function cachedQuizQuestions(int $quizId, bool $forAttempt)
    {
        $cacheKey = $forAttempt ? 'questions:attempt' : 'questions:result';

        $columns = $forAttempt
            ? ['id', 'quiz_id', 'number', 'question', 'options']
            : ['id', 'quiz_id', 'number', 'question', 'options', 'correct_option', 'explanation'];

        return AppCache::remember(
            $cacheKey,
            AppCache::quizTags($quizId),
            AppCache::TTL_QUIZ_QUESTIONS,
            fn () => Question::query()
                ->where('quiz_id', $quizId)
                ->select($columns)
                ->orderBy('number')
                ->get()
        );
    }
}
