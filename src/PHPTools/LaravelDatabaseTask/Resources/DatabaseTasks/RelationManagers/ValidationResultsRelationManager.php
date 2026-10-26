<?php

namespace PHPTools\LaravelDatabaseTask\Resources\DatabaseTasks\RelationManagers;

use Filament\Actions;
use Filament\Infolists;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables;
use Illuminate\Database\Eloquent\Model;
use PHPTools\LaravelDatabaseTask\Enums\TaskStatus;
use PHPTools\LaravelDatabaseTask\Models\DatabaseTaskValidationResult;

class ValidationResultsRelationManager extends RelationManager
{
    protected static string $relationship = 'results';

    public static function getTitle(Model $ownerRecord, string $pageClass): string
    {
        return __('database-task::model.database_task_validation_result.label');
    }

    public function table(Tables\Table $table): Tables\Table
    {
        return $table
            ->columns($this->columns())
            ->recordActions($this->actions())
            ->defaultSort('batch_order')
            ->extraAttributes(fn(): array => $this->shouldHidden() ? ['style' => 'display: none'] : [])
            ->poll(fn(): ?string => $this->shouldPoll() ? '5s' : null);
    }

    protected function columns(): array
    {
        return [
            Tables\Columns\TextColumn::make('batch_order')
                ->label(__('database-task::model.database_task_validation_result.batch_order')),
            Tables\Columns\TextColumn::make('validated_at')
                ->label(__('database-task::model.database_task_validation_result.validated_at'))
                ->dateTime('Y-m-d H:i:s'),
        ];
    }

    protected function actions(): array
    {
        return [
            Actions\ViewAction::make()
                ->modalHeading(__('database-task::model.database_task_validation_result.label'))
                ->infolist($this->actionInfolistSchema(...)),
        ];
    }

    protected function actionInfolistSchema(): array
    {
        return [
            Infolists\Components\TextEntry::make('result_value')
                ->state(static fn(DatabaseTaskValidationResult $record): string => $record->getResultValueAsMarkdown())
                ->markdown(),
        ];
    }

    protected function shouldHidden(): bool
    {
        return $this->getOwnerRecord()->results()->doesntExist();
    }

    protected function shouldPoll(): bool
    {
        return $this->getOwnerRecord()->status === TaskStatus::VALIDATING;
    }
}
