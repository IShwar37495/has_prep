<?php

namespace App\Filament\Resources\Quizzes\Tables;

use App\Models\Quiz;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class QuizzesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('exam')
                    ->badge()
                    ->formatStateUsing(fn (?string $state) => Quiz::EXAMS[$state] ?? $state)
                    ->sortable(),
                TextColumn::make('category')
                    ->badge()
                    ->formatStateUsing(fn (?string $state) => Quiz::CATEGORIES[$state] ?? $state)
                    ->sortable(),
                TextColumn::make('subject')
                    ->searchable()
                    ->placeholder('—')
                    ->toggleable(),
                TextColumn::make('year')
                    ->placeholder('—')
                    ->toggleable()
                    ->sortable(),
                TextColumn::make('slug')
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('questions_count')
                    ->label('Questions')
                    ->counts('questions')
                    ->sortable(),
                TextColumn::make('created_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(),
            ])
            ->defaultSort('created_at', 'desc')
            ->filters([
                SelectFilter::make('exam')
                    ->options(Quiz::EXAMS),
                SelectFilter::make('category')
                    ->options(Quiz::CATEGORIES),
                SelectFilter::make('subject')
                    ->options(fn () => Quiz::query()
                        ->whereNotNull('subject')
                        ->distinct()
                        ->orderBy('subject')
                        ->pluck('subject', 'subject')
                        ->all()),
            ])
            ->recordActions([
                EditAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
