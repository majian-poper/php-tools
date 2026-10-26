<?php

namespace PHPTools\LaravelDatabaseTask\Jobs;

use Illuminate\Bus\Batchable;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\Middleware\Skip;
use Illuminate\Queue\Middleware\SkipIfBatchCancelled;
use Illuminate\Queue\SerializesModels;
use PHPTools\LaravelDatabaseTask\Contracts;
use PHPTools\LaravelDatabaseTask\Enums;
use PHPTools\LaravelDatabaseTask\Exceptions;
use PHPTools\LaravelDatabaseTask\Models;

abstract class HandleTaskJob implements ShouldQueue
{
    use Batchable;
    use Dispatchable;
    use InteractsWithQueue;
    use Queueable;
    use SerializesModels;

    public int $timeout;

    public int $tries;

    public function __construct(protected readonly Models\DatabaseTask $databaseTask)
    {
        $task = $databaseTask->toTask();

        [$this->timeout, $this->tries] = $task instanceof Contracts\JobConfigurableTask
            ? [$task->timeout(), $task->tries()]
            : [config('database-task.queue.timeout', 60), config('database-task.queue.tries', 3)];
    }

    public function displayName(): string
    {
        return \sprintf('%s: %s', class_basename($this), class_basename($this->databaseTask->task_class));
    }

    public function middleware(): array
    {
        return [new SkipIfBatchCancelled, Skip::when($this->databaseTask->status !== $this->handleTaskStatus())];
    }

    public function handle(): void
    {
        try {
            $this->before();

            $this->handleTask($this->databaseTask->toTask());

            $this->after();
        } catch (Exceptions\HaltException $e) {
            // Skip job retry
            $this->fail($e);
        }
    }

    public function failed(\Throwable $e): void
    {
        $this->batch()?->cancel($e);

        $this->databaseTask->toFailedWithOutput($e);

        $this->onFailure($e);
    }

    protected function before(): void {}

    protected function after(): void {}

    protected function onFailure(\Throwable $e): void {}

    protected function getInputs(int $batchOrder): array
    {
        return $this->databaseTask->inputs()
            ->with('file')
            ->whereIn('batch_order', \array_unique([0, $batchOrder]))
            ->orderBy('batch_order')
            ->get()
            ->map->toInput()
            ->all();
    }

    abstract protected function handleTask(Contracts\TaskInterface $task): void;

    abstract protected function handleTaskStatus(): Enums\TaskStatus;
}
