<?php

namespace PHPTools\LaravelDatabaseTask\Events;

use Illuminate\Foundation\Events\Dispatchable;
use PHPTools\LaravelDatabaseTask\Enums\TaskStatus;
use PHPTools\LaravelDatabaseTask\Models\DatabaseTask;

class TaskDispatchFailed
{
    use Dispatchable;

    public function __construct(
        public readonly DatabaseTask $databaseTask,
        public readonly TaskStatus $toStatus,
        public readonly \Throwable $e
    ) {
        //
    }
}
