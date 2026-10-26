<?php

namespace PHPTools\LaravelDatabaseTask\Contracts;

interface JobConfigurableTask
{
    public function shouldBeChained(): bool;

    public function timeout(): int;

    public function tries(): int;
}
