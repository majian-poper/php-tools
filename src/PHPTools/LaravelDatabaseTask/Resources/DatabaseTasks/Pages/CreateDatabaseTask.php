<?php

namespace PHPTools\LaravelDatabaseTask\Resources\DatabaseTasks\Pages;

use Filament\Actions;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Support\Arr;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use PHPTools\LaravelDatabaseTask\Contracts;
use PHPTools\LaravelDatabaseTask\DatabaseTaskPlugin;
use PHPTools\LaravelDatabaseTask\Enums;
use PHPTools\LaravelDatabaseTask\Facades\DatabaseTaskFacade;
use PHPTools\LaravelDatabaseTask\Helper;
use PHPTools\LaravelDatabaseTask\Inputs;
use PHPTools\LaravelDatabaseTask\Models;

class CreateDatabaseTask extends CreateRecord
{
    public static function getResource(): string
    {
        return DatabaseTaskPlugin::getResourceClass();
    }

    public function getTitle(): string | Htmlable
    {
        $taskClassComponent = collect($this->form->getComponents(withActions: false))->first(
            /** @var Forms\Components\Component | Schemas\Components\Component $component */
            static fn($component): bool => \method_exists($component, 'getName') && $component->getName() === 'task_class'
        );

        $state = $taskClassComponent?->getState();

        if (filled($state) && \is_subclass_of($state, Contracts\TaskInterface::class)) {
            return (new $state)->getTitle();
        }

        return parent::getTitle();
    }

    /**
     * @override
     */
    protected function fillForm(): void
    {
        $this->callHook('beforeFill');

        /** @var Models\DatabaseTaskClass $taskClass */
        $taskClass = DatabaseTaskFacade::taskClassModel()::query()
            ->where('md5', request()->route('task_class'))
            ->firstOrFail();

        $this->form->fill(
            [
                'task_class' => $taskClass->task_class,
                'title' => $taskClass->title,
                'description' => '',
                'risk' => Enums\TaskRisk::MEDIUM->value,
                'schedules_at' => null,
                'inputs' => collect($taskClass->task_class::getSupportInputs())
                    ->mapWithKeys(
                        static fn(Contracts\InputInterface $input): array => [
                            $input->getName() => [
                                'input_class' => \get_class($input),
                                'input_value' => null,
                                'is_file' => false,
                                'is_excluded' => false,
                            ],
                        ]
                    )
                    ->all(),
            ]
        );

        $this->callHook('afterFill');
    }

    protected function getFormActions(): array
    {
        return [
            $this->getCreateFormAction(),
            $this->getPreviewFormAction(),
            $this->getCancelFormAction(),
        ];
    }

    protected function handleRecordCreation(array $data): Models\DatabaseTask
    {
        $task = DatabaseTaskFacade::toTask($data['task_class']);
        $inputs = $this->transformInputs(Arr::pull($data, 'inputs'));

        if ($task instanceof Contracts\BatchableTask) {
            $inputs->push(...$task->getBatchableInputs(...$inputs));
        }

        /** @var Models\DatabaseTask $taskModel */
        $taskModel = DatabaseTaskFacade::taskModel()::query()->make([...$data, 'status' => Enums\TaskStatus::CREATED]);

        try {
            $taskModel->getConnection()->beginTransaction();

            $taskModel->user()->associate(Auth::user())->save();

            $inputModels = $inputs->map(
                static fn(Contracts\InputInterface $input): Models\DatabaseTaskInput => Helper::toInputModel($input, $taskModel)
            );

            [$fileInputModels, $textInputModels] = $inputModels->partition(
                static fn(Models\DatabaseTaskInput $inputModel): bool => $inputModel->toInput() instanceof Inputs\FileInput
            );

            $fileInputModels->each->save();

            $textInputModels->map->getAttributes()->chunk(100)->each(
                static fn(Collection $chunk) => $taskModel->inputs()->fillAndInsert($chunk->all())
            );

            Artisan::queue('task:dispatch-validate-job')->afterCommit();

            $taskModel->getConnection()->commit();
        } catch (\Throwable $e) {
            $taskModel->getConnection()->rollBack();

            throw $e;
        }

        return $taskModel;
    }

    protected function getPreviewFormAction(): Actions\Action
    {
        return Actions\Action::make('preview')
            ->label(__('database-task::model.database_task.actions.preview.label'))
            ->modalHidden(
                function (): bool {
                    try {
                        $this->form->validate();
                    } catch (ValidationException $e) {
                        $this->setErrorBag($e->validator->errors());

                        return true;
                    }

                    return false;
                }
            )
            ->modalContent(
                function (): Htmlable {
                    $data = $this->form->getState();

                    $task = DatabaseTaskFacade::toTask($data['task_class']);
                    $inputs = $this->transformInputs(Arr::pull($data, 'inputs'));

                    return $task->preview(...$inputs);
                }
            )
            ->modalFooterActions([]);
    }

    protected function transformInputs(array $inputs): Collection
    {
        return collect($inputs)->map($this->arrayToInput(...))->filter()->values();
    }

    protected function arrayToInput(array $data): ?Contracts\InputInterface
    {
        if (! Arr::has($data, ['input_class', 'input_value', 'is_excluded'])) {
            return null;
        }

        /*
        * input_value 可能是以下类型：
        * AsNumber        => float                    e.g. 123.0
        *  |- multiple    => int string with comma    e.g. "1,2,3"
        * AsBoolean       => bool                     e.g. true | false
        * AsSelect        => array<string | int>      e.g. ["foo", "bar"] | [1, 2, 3]
        * AsDateTime      => string                   e.g. "2023-01-01 00:00:00" | "2023-01-01"
        * AsFile          => TemporaryUploadedFile
        */

        if (blank($value = $data['input_value'])) {
            return null;
        }

        return DatabaseTaskFacade::toInput($data['input_class'])->value($value)->excluded($data['is_excluded']);
    }
}
