<?php

namespace App\Filament\Resources\Quizzes\Schemas;

use App\Models\Quiz;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;
use Illuminate\Support\HtmlString;
use Illuminate\Support\Str;

class QuizForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('exam')
                    ->label('Exam')
                    ->options(Quiz::EXAMS)
                    ->required()
                    ->native(false),

                Select::make('category')
                    ->label('Category')
                    ->options(Quiz::CATEGORIES)
                    ->required()
                    ->native(false)
                    ->live()
                    ->afterStateUpdated(function (callable $set, ?string $state) {
                        if ($state !== 'subject_wise') {
                            $set('subject', null);
                        }
                        if ($state !== 'previous_year') {
                            $set('year', null);
                        }
                    })
                    ->helperText('Subject-wise = topic quiz · Mock Test = full mock · Previous Year Paper = past exam.'),

                TextInput::make('subject')
                    ->label('Subject')
                    ->maxLength(255)
                    ->datalist(fn () => Quiz::query()
                        ->whereNotNull('subject')
                        ->distinct()
                        ->orderBy('subject')
                        ->pluck('subject')
                        ->all())
                    ->visible(fn (callable $get) => $get('category') === 'subject_wise')
                    ->required(fn (callable $get) => $get('category') === 'subject_wise'),

                TextInput::make('year')
                    ->label('Year')
                    ->numeric()
                    ->minValue(1950)
                    ->maxValue((int) date('Y') + 1)
                    ->visible(fn (callable $get) => $get('category') === 'previous_year'),

                TextInput::make('name')
                    ->required()
                    ->maxLength(255)
                    ->live(onBlur: true)
                    ->afterStateUpdated(function (?string $state, callable $set, callable $get) {
                        if (filled($state) && blank($get('slug'))) {
                            $set('slug', Str::slug($state));
                        }
                    }),

                TextInput::make('slug')
                    ->required()
                    ->maxLength(255)
                    ->unique(ignoreRecord: true)
                    ->helperText('URL-friendly identifier. Auto-generated from the name.'),

                Textarea::make('description')
                    ->rows(2)
                    ->maxLength(1000),

                Textarea::make('questions_json')
                    ->label('Questions (JSON)')
                    ->required()
                    ->rows(18)
                    ->autosize()
                    ->helperText(new HtmlString(
                        'Paste an array of questions. Each item: '
                        .'<code>number</code>, <code>question</code>, '
                        .'<code>options</code> (array of strings), '
                        .'<code>answer</code> (1-based index of the correct option), '
                        .'and optional <code>explanation</code>.'
                    ))
                    ->rules(['json']),
            ])
            ->columns(1);
    }
}
