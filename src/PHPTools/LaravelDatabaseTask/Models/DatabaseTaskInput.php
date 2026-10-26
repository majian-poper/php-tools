<?php

namespace PHPTools\LaravelDatabaseTask\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use PHPTools\LaravelDatabaseTask\Contracts;
use PHPTools\LaravelDatabaseTask\Facades\DatabaseTaskFacade;
use PHPTools\LaravelDatabaseTask\Helper;
use PHPTools\LaravelDatabaseTask\Inputs;
use Spatie\MediaLibrary\HasMedia;

/**
 * @property int $database_task_id
 * @property string $input_class
 * @property string $input_value
 * @property bool $is_file
 * @property bool $is_excluded
 * @property int $batch_order
 *
 * @property-read bool $attr_is_file
 */
class DatabaseTaskInput extends Model implements HasMedia
{
    use Concerns\BelongsToTask;
    use Concerns\InteractsWithMedia;

    protected $casts = [
        'database_task_id' => 'int',
        'batch_order' => 'int',
        'input_class' => 'string',
        'input_value' => 'string',
        'is_file' => 'bool',
        'is_excluded' => 'bool',
    ];

    protected $fillable = [
        'database_task_id',
        'batch_order',
        'input_class',
        'input_value',
        'is_file',
        'is_excluded',
    ];

    protected ?Contracts\InputInterface $inputInstance = null;

    public static function booted(): void
    {
        static::created(static fn(self $model) => $model->saveCachedFile());
    }

    // --- DatabaseTask ---

    public static function fromInput(Contracts\InputInterface $input, ?DatabaseTask $databaseTask = null): static
    {
        $model = static::query()->make(
            [
                'batch_order' => $input->getBatchOrder(),
                'input_class' => \get_class($input),
                'input_value' => (string) $input,
                'is_file' => $input instanceof Inputs\FileInput,
                'is_excluded' => $input->isExcluded(),
            ]
        );

        if (filled($databaseTask)) {
            $model->task()->associate($databaseTask);
        }

        $model->inputInstance = $input;

        return $model;
    }

    public function toInput(): Contracts\InputInterface
    {
        if (isset($this->inputInstance)) {
            return $this->inputInstance;
        }

        $isFile = $this->attr_is_file && $this->file;

        /** @var Contracts\InputInterface | Inputs\FileInput $inputInstance */
        $inputInstance = DatabaseTaskFacade::toInput($this->input_class)
            ->excluded($this->is_excluded)
            ->batchOrder($this->batch_order);

        if ($isFile) {
            $inputInstance->value(fn() => $this->file->stream())->filename($this->file->client_original_name);
        } else {
            $inputInstance->value($this->input_value);
        }

        return $this->inputInstance = $inputInstance;
    }

    // --- Attributes ---

    protected function getAttrIsFileAttribute(): bool
    {
        return \is_a($this->input_class, Inputs\FileInput::class, true) && $this->is_file;
    }

    // --- Methods ---

    protected function saveCachedFile(): void
    {
        if (! $this->inputInstance instanceof Inputs\FileInput) {
            return;
        }

        if (! ($this->exists && $this->attr_is_file)) {
            return;
        }

        $file = $this->inputInstance->getUploadedFile() ?? $this->inputInstance->getValue();
        $filename = $this->inputInstance->getFilename();

        $name = \pathinfo($filename, \PATHINFO_FILENAME);
        $extension = \pathinfo($filename, \PATHINFO_EXTENSION);

        $filename = Str::isUuid($name)
            ? $filename
            : \sprintf('%s%s', Str::uuid()->toString(), filled($extension) ? ".{$extension}" : '');

        $fileAddr = $this->addMedia($file->getRealPath());

        if ($file instanceof TemporaryUploadedFile) {
            $fileAddr->setFile(Helper::valueToRemoteFile($file));
        }

        $fileAddr->setName($name)->setFileName($filename)->toMediaCollection();
    }
}
