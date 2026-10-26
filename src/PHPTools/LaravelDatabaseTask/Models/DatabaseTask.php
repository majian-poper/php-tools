<?php

namespace PHPTools\LaravelDatabaseTask\Models;

use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use PHPTools\LaravelDatabaseTask\Contracts;
use PHPTools\LaravelDatabaseTask\Enums;
use PHPTools\LaravelDatabaseTask\Facades\DatabaseTaskFacade;
use PHPTools\LaravelDatabaseTask\Helper;
use PHPTools\LaravelDatabaseTask\Outputs;

/**
 * @property int $id
 * @property string $user_type
 * @property int $user_id
 * @property string $task_class
 * @property string $title
 * @property string $description
 * @property Enums\TaskRisk $risk
 * @property Enums\TaskStatus $status
 * @property \Carbon\CarbonImmutable | null $schedules_at
 *
 * @property-read \Illuminate\Database\Eloquent\Model $user
 * @property-read \Illuminate\Database\Eloquent\Collection<DatabaseTaskInput> $inputs
 * @property-read \Illuminate\Database\Eloquent\Collection<DatabaseTaskInput> $normal_inputs
 * @property-read \Illuminate\Database\Eloquent\Collection<DatabaseTaskInput> $batchable_inputs
 * @property-read \Illuminate\Database\Eloquent\Collection<DatabaseTaskValidationResult> $results
 * @property-read \Illuminate\Database\Eloquent\Collection<DatabaseTaskValidationResult> $normal_results
 * @property-read \Illuminate\Database\Eloquent\Collection<DatabaseTaskValidationResult> $batchable_results
 * @property-read \Illuminate\Database\Eloquent\Collection<DatabaseTaskOutput> $outputs
 * @property-read \Illuminate\Database\Eloquent\Collection<DatabaseTaskOutput> $normal_outputs
 * @property-read \Illuminate\Database\Eloquent\Collection<DatabaseTaskOutput> $batchable_outputs
 */
class DatabaseTask extends Model
{
    use SoftDeletes;

    protected $casts = [
        'user_type' => 'string',
        'user_id' => 'integer',
        'task_class' => 'string',
        'title' => 'string',
        'description' => 'string',
        'risk' => Enums\TaskRisk::class,
        'status' => Enums\TaskStatus::class,
        'schedules_at' => 'immutable_datetime',
    ];

    protected $fillable = [
        'user_type',
        'user_id',
        'task_class',
        'title',
        'description',
        'risk',
        'status',
        'schedules_at',
    ];

    protected ?Contracts\TaskInterface $taskInstance = null;

    // --- DatabaseTask ---

    /**
     * @return Contracts\TaskInterface | \PHPTools\LaravelDatabaseTask\Concerns\InteractsWithTask
     *
     * @throws \RuntimeException if the task class does not implement Contracts\TaskInterface
     */
    public function toTask(): Contracts\TaskInterface
    {
        return $this->taskInstance ??= DatabaseTaskFacade::toTask($this->task_class);
    }

    public function transitionTo(Enums\TaskStatus $to): bool
    {
        $changed = $this->status->canTransitionTo($to)
            ? $this->newQuery()
                ->whereKey($this->getKey())
                ->where('status', $this->status)
                ->lockForUpdate()
                ->update(['status' => $to]) > 0
            : false;

        if (! $changed) {
            throw new \RuntimeException(__('database-task::tasks.errors.task_status_transition_failed', ['status' => $to]));
        }

        $this->setAttribute('status', $to)->syncOriginalAttribute('status');

        return $changed;
    }

    public function saveResult(Contracts\ValidationResultInterface $result): bool
    {
        $saved = $this->exists ? Helper::toResultModel($result, $this)->save() : false;

        if (! $saved) {
            throw new \RuntimeException(__('database-task::tasks.errors.task_result_save_failed'));
        }

        return $saved;
    }

    public function saveOutput(Contracts\OutputInterface $output): bool
    {
        $saved = $this->exists ? Helper::toOutputModel($output, $this)->save() : false;

        if (! $saved) {
            throw new \RuntimeException(__('database-task::tasks.errors.task_output_save_failed'));
        }

        return $saved;
    }

    public function toProcessedWithOutput(Contracts\OutputInterface | string $output): bool
    {
        $output = match (true) {
            $output instanceof Contracts\OutputInterface => $output,
            default => new Outputs\TextOutput($output),
        };

        return $this->getConnection()->transaction(
            fn(): bool => $this->transitionTo(Enums\TaskStatus::PROCESSED) && $this->saveOutput($output)
        );
    }

    public function toFailedWithOutput(Contracts\OutputInterface | \Throwable | string $reason): bool
    {
        $output = match (true) {
            $reason instanceof Contracts\OutputInterface => $reason,
            $reason instanceof \Throwable => new Outputs\TextOutput($reason->getMessage()),
            default => new Outputs\TextOutput($reason),
        };

        return $this->getConnection()->transaction(
            fn(): bool => $this->transitionTo(Enums\TaskStatus::FAILED) && $this->saveOutput($output)
        );
    }

    // --- Task actions ---

    public function requestable(): bool
    {
        return $this->status->canTransitionTo(Enums\TaskStatus::REQUESTED);
    }

    public function previewable(): bool
    {
        return ! \in_array($this->status, [Enums\TaskStatus::PROCESSING, Enums\TaskStatus::PROCESSED, Enums\TaskStatus::FAILED]);
    }

    public function preview(): Htmlable
    {
        return $this->toTask()->preview(...$this->normal_inputs()->get()->map->toInput());
    }

    // --- Relationships ---

    public function user(): BelongsTo
    {
        return $this->morphTo('user');
    }

    public function inputs(): HasMany
    {
        return $this->hasMany(DatabaseTaskFacade::inputModel(), 'database_task_id');
    }

    public function normal_inputs(): HasMany
    {
        return $this->inputs()->where('batch_order', 0);
    }

    public function batchable_inputs(): HasMany
    {
        return $this->inputs()->where('batch_order', '!=', 0);
    }

    public function results(): HasMany
    {
        return $this->hasMany(DatabaseTaskFacade::validationResultModel(), 'database_task_id');
    }

    public function normal_results(): HasMany
    {
        return $this->results()->where('batch_order', 0);
    }

    public function batchable_results(): HasMany
    {
        return $this->results()->where('batch_order', '!=', 0);
    }

    public function outputs(): HasMany
    {
        return $this->hasMany(DatabaseTaskFacade::outputModel(), 'database_task_id');
    }

    public function normal_outputs(): HasMany
    {
        return $this->outputs()->where('batch_order', 0);
    }

    public function batchable_outputs(): HasMany
    {
        return $this->outputs()->where('batch_order', '!=', 0);
    }
}
