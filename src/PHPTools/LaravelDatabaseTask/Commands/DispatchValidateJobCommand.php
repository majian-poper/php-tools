<?php

namespace PHPTools\LaravelDatabaseTask\Commands;

use PHPTools\LaravelDatabaseTask\Contracts;
use PHPTools\LaravelDatabaseTask\Enums;
use PHPTools\LaravelDatabaseTask\Jobs;
use PHPTools\LaravelDatabaseTask\Models;

class DispatchValidateJobCommand extends DispatchCommand
{
    protected $signature = 'task:dispatch-validate-job';

    protected $description = 'Dispatch validate database task jobs.';

    protected function targetStatus(): Enums\TaskStatus
    {
        return Enums\TaskStatus::CREATED;
    }

    protected function toStatus(): Enums\TaskStatus
    {
        return Enums\TaskStatus::VALIDATING;
    }

    protected function taskJobs(Models\DatabaseTask $databaseTask, Contracts\TaskInterface $task): array
    {
        if (! $task instanceof Contracts\ValidatableTask) {
            return [$this->createJob($databaseTask, 0)];
        }

        return parent::taskJobs($databaseTask, $task);
    }

    protected function createJob(Models\DatabaseTask $databaseTask, int $batchOrder): Jobs\HandleTaskJob
    {
        return new Jobs\ValidateTask($databaseTask, $batchOrder);
    }

    protected function createThenJob(Models\DatabaseTask $databaseTask): Jobs\HandleTaskJob
    {
        return new Jobs\MergeResults($databaseTask);
    }

    protected function batchNamePrefix(): string
    {
        return 'Validate';
    }
}
