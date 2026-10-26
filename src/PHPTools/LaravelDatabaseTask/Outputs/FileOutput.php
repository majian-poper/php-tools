<?php

namespace PHPTools\LaravelDatabaseTask\Outputs;

use PHPTools\LaravelDatabaseTask\Concerns;
use PHPTools\LaravelDatabaseTask\Contracts;

class FileOutput implements Contracts\OutputInterface
{
    use Concerns\HasFileValue;
    use Concerns\InteractsWithBatchable;
    use Concerns\Output\HasExpires;

    public function __construct(?string $filename = null, ?string $mode = null)
    {
        if (filled($filename)) {
            $this->value($this->file = $this->createFileObject($filename, $mode ?? 'r+'));
        }
    }

    public function __destruct()
    {
        $this->autoCleanTempFile();
    }
}
