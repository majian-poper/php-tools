<?php

namespace PHPTools\LaravelDatabaseTask\Concerns;

use Illuminate\Support\Str;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;

/**
 * @mixin \SplFileObject
 */
trait HasFileValue
{
    use HasValue {
        value as protected rawSetValue;
        getValue as protected rawGetValue;
    }

    protected bool $autoClean = true;

    protected ?string $filename = null;

    protected ?\SplFileObject $file = null;

    public function __call(string $name, array $arguments)
    {
        $file = $this->getValue();

        if ($file instanceof \SplFileObject && \method_exists($file, $name)) {
            return $file->{$name}(...$arguments);
        }

        throw new \BadMethodCallException("Method {$name} called on non-existent file.");
    }

    public function autoClean(bool $autoClean = true): static
    {
        $this->autoClean = $autoClean;

        return $this;
    }

    public function filename(string $filename): static
    {
        $this->filename = $filename;

        return $this;
    }

    public function getFilename(): ?string
    {
        return $this->filename ?? $this->getValue()?->getFilename();
    }

    /**
     * @param \Closure | \SplFileObject | TemporaryUploadedFile $value
     */
    public function value(mixed $value): static
    {
        $supported = match (true) {
            $value instanceof TemporaryUploadedFile => true,
            $value instanceof \SplFileObject && ! $value instanceof \SplTempFileObject => true,
            $value instanceof \Closure => true,
            default => false,
        };

        if (! $supported) {
            throw new \InvalidArgumentException('Unsupported file value type: ' . \get_debug_type($value));
        }

        $filename = match (true) {
            $value instanceof TemporaryUploadedFile => $value->getClientOriginalName(),
            $value instanceof \SplFileObject && ! $value instanceof \SplTempFileObject => $value->getFilename(),
            default => null,
        };

        $this->rawSetValue($value);

        if (\is_string($filename)) {
            $this->filename($filename);
        }

        return $this;
    }

    public function getValue(): ?\SplFileObject
    {
        return $this->file ??= $this->createTempFile();
    }

    public function getUploadedFile(): ?TemporaryUploadedFile
    {
        $value = $this->evaluate($this->value);

        return $value instanceof TemporaryUploadedFile ? $value : null;
    }

    /**
     * Always returns a stream resource for the original value.
     *
     * @return resource | null
     */
    public function getOriginalStream()
    {
        $value = $this->evaluate($this->value);

        $stream = match (true) {
            $value instanceof TemporaryUploadedFile => $value->readStream(),
            $value instanceof \SplFileObject && ! $value instanceof \SplTempFileObject => \fopen($value->getRealPath(), 'r'),
            \is_resource($value) => $value,
            default => null,
        };

        return \is_resource($stream) ? $stream : null;
    }

    protected function createTempFile(): \SplFileObject
    {
        try {
            $stream = $this->getOriginalStream();

            if (! $this->isBlockingResource($stream)) {
                throw new \RuntimeException('Stream is not a blocking resource.');
            }

            $tempFilePath = $this->getTempFilePath();

            $tempFile = \fopen($tempFilePath, 'w+');

            if ($tempFile === false) {
                throw new \RuntimeException('Failed to create temporary file.');
            }

            if (\stream_copy_to_stream($stream, $tempFile) === false) {
                throw new \RuntimeException('Failed to copy stream to temporary file.');
            }

            return $this->createFileObject($tempFilePath, 'r+');
        } catch (\Throwable $e) {
            if (isset($tempFilePath)) {
                \unlink($tempFilePath);
            }

            throw new \RuntimeException('Failed to create temporary file from stream.', previous: $e);
        } finally {
            if (isset($stream) && \is_resource($stream)) {
                \fclose($stream);
            }

            if (isset($tempFile) && \is_resource($tempFile)) {
                \fclose($tempFile);
            }
        }
    }

    protected function isBlockingResource($stream = null): bool
    {
        if (! \is_resource($stream)) {
            return false;
        }

        $metadata = \stream_get_meta_data($stream);

        return ($metadata['blocked'] ?? true) === true;
    }

    protected function getTempFilePath(): string
    {
        $temp = \tempnam(\sys_get_temp_dir(), \sprintf('dbtask_%s_', Str::snake(class_basename(static::class))));

        if ($temp === false) {
            throw new \RuntimeException('Failed to create temporary file.');
        }

        return $temp;
    }

    protected function createFileObject(string $filePath, string $mode = 'r'): \SplFileObject
    {
        return new \SplFileObject($filePath, $mode);
    }

    protected function autoCleanTempFile(): bool
    {
        if (! $this->autoClean) {
            return false;
        }

        if ($this->file instanceof \SplFileObject && $this->file->isWritable()) {
            \unlink($this->file->getRealPath());
        }

        unset($this->file);

        return true;
    }
}
