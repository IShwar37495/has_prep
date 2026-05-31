<?php

namespace App\Filament\Resources\Quizzes\Pages;

use App\Filament\Resources\Quizzes\QuizResource;
use App\Models\Question;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditQuiz extends EditRecord
{
    protected static string $resource = QuizResource::class;

    /** @var array<int, array<string, mixed>> */
    protected array $parsedQuestions = [];

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }

    protected function mutateFormDataBeforeFill(array $data): array
    {
        $data['questions_json'] = \json_encode(
            $this->record->questions->map(fn (Question $q) => [
                'number' => $q->number,
                'question' => $q->question,
                'options' => $q->options,
                'answer' => $q->correct_option,
                'explanation' => $q->explanation,
            ])->all(),
            JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
        );

        return $data;
    }

    protected function mutateFormDataBeforeSave(array $data): array
    {
        $this->parsedQuestions = Question::parseQuestionsJson($data['questions_json'] ?? null);

        unset($data['questions_json']);

        return $data;
    }

    protected function afterSave(): void
    {
        $this->record->questions()->delete();
        $this->record->questions()->createMany($this->parsedQuestions);
    }
}
