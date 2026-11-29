<?php

namespace App\Filament\Resources\Packs\RelationManagers;

use App\Models\Pack;
use App\Models\Question;
use App\Support\Packs;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;

/** A quiz's questions on the review list, each reviewable and flaggable on its own. */
class QuestionsRelationManager extends RelationManager
{
    protected static string $relationship = 'questions';

    public static function getTitle(Model $ownerRecord, string $pageClass): string
    {
        return __('review.questions');
    }

    public function isReadOnly(): bool
    {
        return false;
    }

    public function table(Table $table): Table
    {
        $done = fn (string $key) => Notification::make()->success()->title(__($key, ['title' => __('review.question')]))->send();

        return $table
            ->recordTitleAttribute('text')
            ->defaultSort('sort_order')
            ->columns([
                TextColumn::make('text')->label(__('review.question'))->wrap()
                    ->description(fn (Question $record) => __('review.answer_line', ['answer' => $record->answers[$record->correct] ?? ''])),
                TextColumn::make('reference')->label(__('review.reference'))->wrap()
                    ->state(fn (Question $record) => $record->ref_scripture
                        ?? ($record->sermon ? __('review.sermon_ref', ['code' => $record->sermon->code, 'title' => $record->sermon->title, 'n' => $record->ref_paragraph]) : '—')),
                TextColumn::make('quote')->label(__('review.quote'))->wrap()->limit(220)->placeholder('—'),
                TextColumn::make('review_state')->label(__('review.review_state'))->badge()
                    ->formatStateUsing(fn (string $state) => __("review.states.$state"))
                    ->color(fn (string $state) => match ($state) {
                        'flagged' => 'danger', 'reviewed' => 'success', default => 'warning'
                    })
                    ->description(fn (Question $record) => $record->flags()->whereNull('resolved_at')->pluck('reason')->implode(' · ') ?: null),
            ])
            ->filters([
                SelectFilter::make('review_state')->label(__('review.review_state'))
                    ->options(collect(['unreviewed', 'reviewed', 'flagged'])->mapWithKeys(fn ($s) => [$s => __("review.states.$s")])->all()),
            ])
            ->recordActions([
                Action::make('reviewed')->label(__('review.mark_reviewed'))->icon(Heroicon::OutlinedCheckBadge)->color('success')
                    ->visible(fn (Question $record) => $record->review_state === Pack::UNREVIEWED)
                    ->action(function (Question $record) use ($done) {
                        app(Packs::class)->markReviewed($record, auth()->user());
                        $done('review.marked');
                    }),
                Action::make('restore')->label(__('review.restore'))->icon(Heroicon::OutlinedEye)->color('success')
                    ->visible(fn (Question $record) => $record->review_state === Pack::FLAGGED)
                    ->action(function (Question $record) use ($done) {
                        app(Packs::class)->restore($record, auth()->user());
                        $done('review.restored');
                    }),
                Action::make('correct')->label(__('review.correct'))->icon(Heroicon::OutlinedPencilSquare)->color('gray')
                    ->url(fn (Question $record) => "/studio/{$record->pack_id}"),
                Action::make('remove')->label(__('review.remove'))->icon(Heroicon::OutlinedTrash)->color('danger')
                    ->requiresConfirmation()->modalDescription(__('review.remove_question_confirm'))
                    ->action(function (Question $record) use ($done) {
                        app(Packs::class)->remove($record, auth()->user());
                        $done('review.removed');
                    }),
            ]);
    }
}
