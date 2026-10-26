<?php

namespace PHPTools\LaravelDatabaseTask\Jobs;

use PHPTools\LaravelDatabaseTask\Contracts;
use PHPTools\LaravelDatabaseTask\Enums;
use PHPTools\LaravelDatabaseTask\Events;

class MergeOutputs extends HandleTaskJob
{
    public function handleTask(Contracts\TaskInterface $task): void
    {
        $task instanceof Contracts\BatchableTask
            ? $this->handleBatchableTask($task)
            : $this->handleNonBatchableTask($task);
    }

    protected function handleBatchableTask(Contracts\BatchableTask $task): void
    {
        $this->databaseTask->outputs()->where('batch_order', 0)->delete();

        $outputs = $this->databaseTask->batchable_outputs()->with('file')->orderBy('batch_order')->get()->map->toOutput();

        $mergedOutput = $task->mergeBatchableOutputs(...$outputs)->batchOrder(0);

        $this->databaseTask->toProcessedWithOutput($mergedOutput);
    }

    protected function handleNonBatchableTask(Contracts\TaskInterface $task): void
    {
        $this->databaseTask->transitionTo(Enums\TaskStatus::PROCESSED);
    }

    protected function handleTaskStatus(): Enums\TaskStatus
    {
        return Enums\TaskStatus::PROCESSING;
    }

    protected function onFailure(\Throwable $e): void
    {
        Events\TaskProcessFailed::dispatch($this->databaseTask, 0, $e);
    }
}
