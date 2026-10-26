<?php

namespace PHPTools\LaravelDatabaseTask\Inputs;

use PHPTools\LaravelDatabaseTask\Concerns;
use PHPTools\LaravelDatabaseTask\Contracts;

class FileInput implements Contracts\InputInterface
{
    use Concerns\Input\AsFile;
    use Concerns\InteractsWithBatchable;

    public function __destruct()
    {
        $this->autoCleanTempFile();
    }
}
