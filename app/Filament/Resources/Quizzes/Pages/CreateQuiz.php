<?php

namespace App\Filament\Resources\Quizzes\Pages;

use App\Filament\Resources\Quizzes\QuizResource;
use App\Models\Question;
use Filament\Resources\Pages\CreateRecord;

class CreateQuiz extends CreateRecord
{
    protected static string $resource = QuizResource::class;

    /** @var array<int, array<string, mixed>> */
    protected array $parsedQuestions = [];

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $this->parsedQuestions = Question::parseQuestionsJson($data['questions_json'] ?? null);

        unset($data['questions_json']);

        return $data;
    }

    protected function afterCreate(): void
    {
        $this->record->questions()->createMany($this->parsedQuestions);
    }
}
