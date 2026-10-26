<?php

namespace PHPTools\LaravelDatabaseTask\Contracts;

interface ValidatableTask
{
    public function validate(InputInterface ...$inputs): ?ValidationResultInterface;
}
