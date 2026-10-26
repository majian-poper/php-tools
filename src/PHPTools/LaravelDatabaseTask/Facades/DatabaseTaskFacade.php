<?php

namespace PHPTools\LaravelDatabaseTask\Facades;

use Illuminate\Support\Facades\Facade;
use PHPTools\LaravelDatabaseTask\DatabaseTaskManager;

/**
 * @see \PHPTools\LaravelDatabaseTask\DatabaseTaskManager
 *
 * @method static class-string<\PHPTools\LaravelDatabaseTask\Models\DatabaseTaskClass> taskClassModel()
 * @method static class-string<\PHPTools\LaravelDatabaseTask\Models\DatabaseTaskFile> fileModel()
 * @method static class-string<\PHPTools\LaravelDatabaseTask\Models\DatabaseTask> taskModel()
 * @method static class-string<\PHPTools\LaravelDatabaseTask\Models\DatabaseTaskInput> inputModel()
 * @method static class-string<\PHPTools\LaravelDatabaseTask\Models\DatabaseTaskOutput> outputModel()
 * @method static class-string<\PHPTools\LaravelDatabaseTask\Models\DatabaseTaskValidationResult> validationResultModel()
 * @method static \PHPTools\LaravelDatabaseTask\Contracts\TaskInterface toTask(string $taskClass)
 * @method static \PHPTools\LaravelDatabaseTask\Contracts\InputInterface toInput(string $inputClass)
 * @method static \PHPTools\LaravelDatabaseTask\Contracts\OutputInterface toOutput(string $outputClass)
 * @method static \PHPTools\LaravelDatabaseTask\Contracts\ValidationResultInterface toValidationResult(string $validationResultClass)
 */
class DatabaseTaskFacade extends Facade
{
    protected static function getFacadeAccessor(): string
    {
        return DatabaseTaskManager::class;
    }
}
