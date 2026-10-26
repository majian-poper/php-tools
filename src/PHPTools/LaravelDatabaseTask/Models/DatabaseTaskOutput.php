<?php

namespace PHPTools\LaravelDatabaseTask\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;
use PHPTools\LaravelDatabaseTask\Contracts;
use PHPTools\LaravelDatabaseTask\Facades\DatabaseTaskFacade;
use PHPTools\LaravelDatabaseTask\Outputs;
use Spatie\MediaLibrary\HasMedia;

/**
 * @property int $database_task_id
 * @property string $output_class
 * @property string $output_value
 * @property bool $is_file
 * @property int $batch_order
 * @property \Carbon\CarbonImmutable | null $expires_at
 *
 * @property-read bool $attr_is_file
 *
 * @property-read DatabaseTask $task
 */
class DatabaseTaskOutput extends Model implements HasMedia
{
    use Concerns\BelongsToTask;
    use Concerns\InteractsWithMedia;

    protected $casts = [
        'database_task_id' => 'int',
        'batch_order' => 'int',
        'output_class' => 'string',
        'output_value' => 'string',
        'is_file' => 'bool',
        'expires_at' => 'immutable_datetime',
    ];

    protected $fillable = [
        'database_task_id',
        'batch_order',
        'output_class',
        'output_value',
        'is_file',
        'expires_at',
    ];

    protected ?Contracts\OutputInterface $outputInstance = null;

    public static function booted(): void
    {
        static::created(static fn(self $model) => $model->saveCachedFile());
    }

    public static function fromOutput(Contracts\OutputInterface $output, ?DatabaseTask $databaseTask = null): static
    {
        $model = static::query()->make(
            [
                'batch_order' => $output->getBatchOrder(),
                'output_class' => \get_class($output),
                'output_value' => (string) $output,
                'is_file' => $output instanceof Outputs\FileOutput,
                'expires_at' => $output->getExpiresAt(),
            ]
        );

        if (filled($databaseTask)) {
            $model->task()->associate($databaseTask);
        }

        $model->outputInstance = $output;

        return $model;
    }

    public function toOutput(): Contracts\OutputInterface
    {
        if (isset($this->outputInstance)) {
            return $this->outputInstance;
        }

        $isFile = $this->attr_is_file && $this->file;

        /** @var Contracts\OutputInterface | Outputs\FileOutput $outputInstance */
        $outputInstance = DatabaseTaskFacade::toOutput($this->output_class)
            ->expiresAt($this->expires_at)
            ->batchOrder($this->batch_order);

        if ($isFile) {
            $outputInstance->value(fn() => $this->file->stream())->filename($this->file->client_original_name);
        } else {
            $outputInstance->value($this->output_value);
        }

        return $this->outputInstance = $outputInstance;
    }

    // --- Expiration Management ---

    public function isExpired(): bool
    {
        return $this->expires_at?->isPast() ?? false;
    }

    public function isValid(): bool
    {
        return ! $this->isExpired();
    }

    // --- Attributes ---

    protected function getAttrIsFileAttribute(): bool
    {
        return \is_a($this->output_class, Outputs\FileOutput::class, true) && $this->is_file;
    }

    // --- Methods ---

    protected function saveCachedFile(): void
    {
        if (! $this->outputInstance instanceof Outputs\FileOutput) {
            return;
        }

        if (! ($this->exists && $this->attr_is_file)) {
            return;
        }

        $file = $this->outputInstance->getValue();
        $filename = $this->outputInstance->getFilename();

        $name = \pathinfo($filename, \PATHINFO_FILENAME);
        $extension = \pathinfo($filename, \PATHINFO_EXTENSION);

        $filename = Str::isUuid($name)
            ? $filename
            : \sprintf('%s%s', Str::uuid()->toString(), filled($extension) ? ".{$extension}" : '');

        $this->addMedia($file->getRealPath())->setName($name)->setFileName($filename)->toMediaCollection();
    }
}
