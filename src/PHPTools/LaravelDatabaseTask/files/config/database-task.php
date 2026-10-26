<?php

return [

    'implementations' => [
        'database_task' => \PHPTools\LaravelDatabaseTask\Models\DatabaseTask::class,
        'database_task_input' => \PHPTools\LaravelDatabaseTask\Models\DatabaseTaskInput::class,
        'database_task_output' => \PHPTools\LaravelDatabaseTask\Models\DatabaseTaskOutput::class,
        'database_task_file' => \PHPTools\LaravelDatabaseTask\Models\DatabaseTaskFile::class,
        'database_task_class' => \PHPTools\LaravelDatabaseTask\Models\DatabaseTaskClass::class,
    ],

    'tasks' => [
        'classes' => [],
    ],

    'queue' => [
        'timeout' => 60,
        'tries' => 3,
        'delay' => 5,
    ],

    'command' => [
        'lock_ttl' => 60,
        'delay' => 5,
    ],

];
