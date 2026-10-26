<?php

namespace PHPTools\LaravelDatabaseTask;

use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use PHPTools\LaravelDatabaseTask\Facades\DatabaseTaskFacade;
use Spatie\MediaLibrary\Support\RemoteFile;

class Helper
{
    public static function toInputModel(Contracts\InputInterface $input, Models\DatabaseTask $databaseTask): Models\DatabaseTaskInput
    {
        return DatabaseTaskFacade::inputModel()::fromInput($input, $databaseTask);
    }

    public static function toOutputModel(Contracts\OutputInterface $output, Models\DatabaseTask $databaseTask): Models\DatabaseTaskOutput
    {
        return DatabaseTaskFacade::outputModel()::fromOutput($output, $databaseTask);
    }

    public static function toResultModel(Contracts\ValidationResultInterface $result, Models\DatabaseTask $databaseTask): Models\DatabaseTaskValidationResult
    {
        return DatabaseTaskFacade::validationResultModel()::fromResult($result, $databaseTask);
    }

    public static function valueIsFile(mixed $value): bool
    {
        if ($value instanceof TemporaryUploadedFile) {
            return true;
        }

        if ($value instanceof \SplFileObject && $value->isReadable()) {
            return true;
        }

        return false;
    }

    /**
     * @param null | bool | int | string | array | \DateTime | TemporaryUploadedFile | \SplFileObject $value
     */
    public static function valueToString(mixed $value): string
    {
        return match (true) {
            $value instanceof \DateTimeInterface => $value->format('Y-m-d H:i:s'),
            static::valueIsFile($value) => '',
            \is_null($value) => '',
            \is_string($value), \is_numeric($value) => (string) $value,
            \is_bool($value) => $value ? '1' : '0',
            \is_array($value) => \implode(',', $value),
            default => throw new \InvalidArgumentException('Unsupported value type.'),
        };
    }

    public static function valueToRemoteFile(TemporaryUploadedFile $value): RemoteFile
    {
        $invader = invade($value);

        return new RemoteFile($invader->__get('path'), $invader->__get('disk'));
    }
}
