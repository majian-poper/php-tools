<?php

namespace PHPTools\LaravelDatabaseTask\Events;

use Illuminate\Foundation\Events\Dispatchable;
use PHPTools\LaravelDatabaseTask\Enums\TaskStatus;
use PHPTools\LaravelDatabaseTask\Models\DatabaseTask;

class TaskDispatching
{
    use Dispatchable;

    public function __construct(public readonly DatabaseTask $databaseTask, public readonly TaskStatus $toStatus)
    {
        //
    }
}
