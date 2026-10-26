<?php

namespace PHPTools\LaravelDatabaseTask\Commands;

use Illuminate\Database\Eloquent\Builder;
use PHPTools\LaravelDatabaseTask\Enums;
use PHPTools\LaravelDatabaseTask\Jobs;
use PHPTools\LaravelDatabaseTask\Models;

class DispatchProcessJobCommand extends DispatchCommand
{
    protected $signature = 'task:dispatch-process-job';

    protected $description = 'Dispatch process database task jobs.';

    protected function query(): Builder
    {
        return parent::query()->where(
            static fn(Builder $query) => $query->whereNull('schedules_at')->orWhere('schedules_at', '<=', now())
        );
    }

    protected function targetStatus(): Enums\TaskStatus
    {
        return Enums\TaskStatus::READY;
    }

    protected function toStatus(): Enums\TaskStatus
    {
        return Enums\TaskStatus::PROCESSING;
    }

    protected function createJob(Models\DatabaseTask $databaseTask, int $batchOrder): Jobs\HandleTaskJob
    {
        return new Jobs\ProcessTask($databaseTask, $batchOrder);
    }

    protected function createThenJob(Models\DatabaseTask $databaseTask): Jobs\HandleTaskJob
    {
        return new Jobs\MergeOutputs($databaseTask);
    }

    protected function batchNamePrefix(): string
    {
        return 'Process';
    }
}
