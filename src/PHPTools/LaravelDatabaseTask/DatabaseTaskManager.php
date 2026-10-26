<?php

namespace PHPTools\LaravelDatabaseTask;

use Illuminate\Contracts\Foundation\Application;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class DatabaseTaskManager
{
    /**
     * The configuration repository instance.
     *
     * @var \Illuminate\Contracts\Config\Repository
     */
    protected $config;

    public function __construct(Application $app)
    {
        $this->config = $app->make('config');
    }

    /**
     * @return class-string<Models\DatabaseTaskClass>
     */
    public function taskClassModel(): string
    {
        return $this->resolveModelClass(Models\DatabaseTaskClass::class);
    }

    /**
     * @return class-string<Models\DatabaseTaskFile>
     */
    public function fileModel(): string
    {
        return $this->resolveModelClass(Models\DatabaseTaskFile::class);
    }

    /**
     * @return class-string<Models\DatabaseTask>
     */
    public function taskModel(): string
    {
        return $this->resolveModelClass(Models\DatabaseTask::class);
    }

    /**
     * @return class-string<Models\DatabaseTaskInput>
     */
    public function inputModel(): string
    {
        return $this->resolveModelClass(Models\DatabaseTaskInput::class);
    }

    /**
     * @return class-string<Models\DatabaseTaskOutput>
     */
    public function outputModel(): string
    {
        return $this->resolveModelClass(Models\DatabaseTaskOutput::class);
    }

    /**
     * @return class-string<Models\DatabaseTaskValidationResult>
     */
    public function validationResultModel(): string
    {
        return $this->resolveModelClass(Models\DatabaseTaskValidationResult::class);
    }

    public function toTask(string $taskClass): Contracts\TaskInterface
    {
        return $this->resolveContractInstance($taskClass, Contracts\TaskInterface::class);
    }

    public function toInput(string $inputClass): Contracts\InputInterface
    {
        return $this->resolveContractInstance($inputClass, Contracts\InputInterface::class);
    }

    public function toOutput(string $outputClass): Contracts\OutputInterface
    {
        return $this->resolveContractInstance($outputClass, Contracts\OutputInterface::class);
    }

    public function toValidationResult(string $validationResultClass): Contracts\ValidationResultInterface
    {
        return $this->resolveContractInstance($validationResultClass, Contracts\ValidationResultInterface::class);
    }

    /**
     * @param class-string<Model> $modelClass
     *
     * @return class-string<Model>
     *
     * @throws \InvalidArgumentException if the model class does not exist or is not a subclass of Model
     */
    protected function resolveModelClass(string $modelClass): string
    {
        if (! (\class_exists($modelClass) && \is_subclass_of($modelClass, Model::class))) {
            throw new \InvalidArgumentException("Model class {$modelClass} does not exist.");
        }

        $key = Str::snake(class_basename($modelClass));

        $configModelClass = $this->config->get("database-task.implementations.{$key}", $modelClass);

        if (\is_a($configModelClass, $modelClass, true)) {
            $modelClass = $configModelClass;
        }

        return $modelClass;
    }

    /**
     * @template T of object
     *
     * @param class-string<T> $classString
     * @param class-string $interface
     *
     * @return T
     *
     * @throws \RuntimeException if the class does not exist or does not implement the interface
     */
    protected function resolveContractInstance(string $classString, string $interface): object
    {
        if (! \class_exists($classString) || ! \is_subclass_of($classString, $interface)) {
            throw new \RuntimeException(
                __('database-task::tasks.errors.class_not_found', ['class' => $classString])
            );
        }

        return app($classString);
    }
}
