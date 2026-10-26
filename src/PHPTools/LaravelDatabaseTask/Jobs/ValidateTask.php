<?php

namespace PHPTools\LaravelDatabaseTask\Jobs;

use PHPTools\LaravelDatabaseTask\Contracts;
use PHPTools\LaravelDatabaseTask\Enums;
use PHPTools\LaravelDatabaseTask\Events;
use PHPTools\LaravelDatabaseTask\Models;

class ValidateTask extends HandleTaskJob
{
    public function __construct(Models\DatabaseTask $databaseTask, public readonly int $batchOrder)
    {
        parent::__construct($databaseTask);
    }

    protected function handleTask(Contracts\TaskInterface $task): void
    {
        $this->databaseTask->results()->where('batch_order', $this->batchOrder)->delete();

        if (! $task instanceof Contracts\ValidatableTask) {
            return;
        }

        $result = $task->validate(...$this->getInputs($this->batchOrder))?->batchOrder($this->batchOrder);

        if (isset($result)) {
            $this->databaseTask->saveResult($result);
        }
    }

    protected function handleTaskStatus(): Enums\TaskStatus
    {
        return Enums\TaskStatus::VALIDATING;
    }

    protected function before(): void
    {
        Events\TaskValidating::dispatch($this->databaseTask, $this->batchOrder);
    }

    protected function after(): void
    {
        Events\TaskValidated::dispatch($this->databaseTask, $this->batchOrder);
    }

    protected function onFailure(\Throwable $e): void
    {
        Events\TaskValidateFailed::dispatch($this->databaseTask, $this->batchOrder, $e);
    }
}
