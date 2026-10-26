<?php

namespace PHPTools\LaravelDatabaseTask\Commands;

use Illuminate\Console\Command;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\Cache;
use PHPTools\LaravelDatabaseTask\Contracts;
use PHPTools\LaravelDatabaseTask\Enums;
use PHPTools\LaravelDatabaseTask\Events;
use PHPTools\LaravelDatabaseTask\Facades\DatabaseTaskFacade;
use PHPTools\LaravelDatabaseTask\Jobs;
use PHPTools\LaravelDatabaseTask\Models;

abstract class DispatchCommand extends Command
{
    public function handle(): int
    {
        Cache::lock($this->signature, config('database-task.command.lock_ttl', 90))->get(
            function () {
                $targets = $this->query()->limit(2)->get();

                if (filled($next = $targets->shift())) {
                    $this->dispatch($next);
                }

                if ($targets->isNotEmpty()) {
                    Artisan::queue($this->signature)->delay(config('database-task.command.delay', 5));
                }
            }
        );

        return 0;
    }

    protected function query(): Builder
    {
        return DatabaseTaskFacade::taskModel()::query()
            ->where('status', $this->targetStatus())
            ->orderBy('id');
    }

    abstract protected function targetStatus(): Enums\TaskStatus;

    abstract protected function toStatus(): Enums\TaskStatus;

    protected function dispatch(Models\DatabaseTask $databaseTask): void
    {
        $toStatus = $this->toStatus();

        try {
            $this->before($databaseTask, $toStatus);

            $databaseTask->transitionTo($toStatus);

            $this->dispatchJobBatch($databaseTask);

            $this->after($databaseTask, $toStatus);
        } catch (\Throwable $e) {
            $this->failed($databaseTask, $toStatus, $e);
        }
    }

    protected function before(Models\DatabaseTask $databaseTask, Enums\TaskStatus $toStatus): void
    {
        Events\TaskDispatching::dispatch($databaseTask, $toStatus);
    }

    protected function after(Models\DatabaseTask $databaseTask, Enums\TaskStatus $toStatus): void
    {
        Events\TaskDispatched::dispatch($databaseTask, $toStatus);
    }

    protected function failed(Models\DatabaseTask $databaseTask, Enums\TaskStatus $toStatus, \Throwable $e): void
    {
        $databaseTask->toFailedWithOutput($e);

        Events\TaskDispatchFailed::dispatch($databaseTask, $toStatus, $e);
    }

    protected function dispatchJobBatch(Models\DatabaseTask $databaseTask): void
    {
        $jobs = $this->taskJobs($databaseTask, $databaseTask->toTask());
        $thenJob = $this->createThenJob($databaseTask);
        $batchName = $this->batchName($databaseTask);

        Bus::batch($jobs)
            ->then(static fn() => dispatch($thenJob)->delay(config('database-task.queue.delay', 5)))
            ->name($batchName)
            ->dispatch();
    }

    /**
     * @return array<Jobs\HandleTaskJob>
     */
    protected function taskJobs(Models\DatabaseTask $databaseTask, Contracts\TaskInterface $task): array
    {
        if (! $task instanceof Contracts\BatchableTask) {
            return [$this->createJob($databaseTask, 0)];
        }

        $batchOrders = $databaseTask->batchable_inputs()
            ->distinct()
            ->orderBy('batch_order')
            ->pluck('batch_order')
            ->map(static fn($batchOrder): int => (int) $batchOrder);

        if ($batchOrders->isEmpty()) {
            throw new \RuntimeException(__('database-task::tasks.errors.task_batchable_inputs_not_found'));
        }

        $jobs = $batchOrders
            ->map(fn(int $batchOrder): Jobs\HandleTaskJob => $this->createJob($databaseTask, $batchOrder))
            ->all();

        if ($task instanceof Contracts\JobConfigurableTask && $task->shouldBeChained()) {
            return [$jobs];
        }

        return $jobs;
    }

    protected function batchName(Models\DatabaseTask $databaseTask): string
    {
        return \sprintf(
            '%s: %s#%d',
            $this->batchNamePrefix(),
            class_basename($databaseTask->task_class),
            $databaseTask->id
        );
    }

    abstract protected function createJob(Models\DatabaseTask $databaseTask, int $batchOrder): Jobs\HandleTaskJob;

    abstract protected function createThenJob(Models\DatabaseTask $databaseTask): Jobs\HandleTaskJob;

    abstract protected function batchNamePrefix(): string;
}
