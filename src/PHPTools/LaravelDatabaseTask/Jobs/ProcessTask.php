<?php

namespace PHPTools\LaravelDatabaseTask\Jobs;

use PHPTools\LaravelDatabaseTask\Contracts;
use PHPTools\LaravelDatabaseTask\Enums;
use PHPTools\LaravelDatabaseTask\Events;
use PHPTools\LaravelDatabaseTask\Models;

class ProcessTask extends HandleTaskJob
{
    public function __construct(Models\DatabaseTask $databaseTask, public readonly int $batchOrder)
    {
        parent::__construct($databaseTask);
    }

    protected function handleTask(Contracts\TaskInterface $task): void
    {
        $this->databaseTask->outputs()->where('batch_order', $this->batchOrder)->delete();

        $output = $task->run(...$this->getInputs($this->batchOrder))->batchOrder($this->batchOrder);

        $this->databaseTask->saveOutput($output);
    }

    protected function handleTaskStatus(): Enums\TaskStatus
    {
        return Enums\TaskStatus::PROCESSING;
    }

    protected function before(): void
    {
        Events\TaskProcessing::dispatch($this->databaseTask, $this->batchOrder);
    }

    protected function after(): void
    {
        Events\TaskProcessed::dispatch($this->databaseTask, $this->batchOrder);
    }

    protected function onFailure(\Throwable $e): void
    {
        Events\TaskProcessFailed::dispatch($this->databaseTask, $this->batchOrder, $e);
    }
}
