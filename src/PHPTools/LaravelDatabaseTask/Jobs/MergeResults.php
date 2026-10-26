<?php

namespace PHPTools\LaravelDatabaseTask\Jobs;

use PHPTools\LaravelDatabaseTask\Contracts;
use PHPTools\LaravelDatabaseTask\Enums;
use PHPTools\LaravelDatabaseTask\Events;

class MergeResults extends HandleTaskJob
{
    public function handleTask(Contracts\TaskInterface $task): void
    {
        $task instanceof Contracts\ValidatableTask
            ? $this->handleValidatableTask($task)
            : $this->handleNonValidatableTask($task);
    }

    protected function handleValidatableTask(Contracts\ValidatableTask $task): void
    {
        if ($this->databaseTask->results()->exists()) {
            throw new \RuntimeException(__('database-task::tasks.errors.task_validation_failed'));
        }

        $this->databaseTask->transitionTo(Enums\TaskStatus::VALIDATED);
    }

    protected function handleNonValidatableTask(Contracts\TaskInterface $task): void
    {
        $this->databaseTask->transitionTo(Enums\TaskStatus::VALIDATED);
    }

    protected function handleTaskStatus(): Enums\TaskStatus
    {
        return Enums\TaskStatus::VALIDATING;
    }

    protected function onFailure(\Throwable $e): void
    {
        Events\TaskValidateFailed::dispatch($this->databaseTask, 0, $e);
    }
}
