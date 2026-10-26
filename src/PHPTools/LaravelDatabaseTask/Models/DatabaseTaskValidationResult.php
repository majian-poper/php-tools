<?php

namespace PHPTools\LaravelDatabaseTask\Models;

use Illuminate\Database\Eloquent\Model;
use PHPTools\LaravelDatabaseTask\Contracts;
use PHPTools\LaravelDatabaseTask\Facades\DatabaseTaskFacade;

/**
 * @property int $database_task_id
 * @property int $batch_order
 * @property string $result_class
 * @property array $result_value
 * @property \DateTimeImmutable $validated_at
 */
class DatabaseTaskValidationResult extends Model
{
    use Concerns\BelongsToTask;

    protected $casts = [
        'database_task_id' => 'int',
        'batch_order' => 'int',
        'result_class' => 'string',
        'result_value' => 'array',
        'validated_at' => 'immutable_datetime',
    ];

    protected $fillable = [
        'database_task_id',
        'batch_order',
        'result_class',
        'result_value',
        'validated_at',
    ];

    protected ?Contracts\ValidationResultInterface $resultInstance = null;

    // --- DatabaseTask ---

    public static function fromResult(Contracts\ValidationResultInterface $result, ?DatabaseTask $databaseTask = null): static
    {
        $model = static::query()->make(
            [
                'batch_order' => $result->getBatchOrder(),
                'result_class' => \get_class($result),
                'result_value' => $result->getValue(),
                'validated_at' => $result->getValidatedAt(),
            ]
        );

        if (filled($databaseTask)) {
            $model->task()->associate($databaseTask);
        }

        $model->resultInstance = $result;

        return $model;
    }

    public function toResult(): Contracts\ValidationResultInterface
    {
        return $this->resultInstance ??= DatabaseTaskFacade::toValidationResult($this->result_class)
            ->value($this->result_value)
            ->validatedAt($this->validated_at)
            ->batchOrder($this->batch_order);
    }

    public function getResultValueAsMarkdown(): string
    {
        $json = \json_encode(
            $this->result_value,
            \JSON_PRETTY_PRINT | \JSON_UNESCAPED_UNICODE | \JSON_UNESCAPED_SLASHES | \JSON_THROW_ON_ERROR
        );

        return '    ' . \str_replace("\n", "\n    ", $json);
    }
}
