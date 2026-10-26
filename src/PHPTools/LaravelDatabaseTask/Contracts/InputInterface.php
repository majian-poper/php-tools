<?php

namespace PHPTools\LaravelDatabaseTask\Contracts;

use PHPTools\LaravelDatabaseTask\Enums\InputType;

interface InputInterface extends \Stringable, Batchable
{
    public function getType(): InputType;

    public function getLabel(): string;

    public function getName(): string;

    public function getValue(): null | bool | int | string | array | \DateTimeInterface | \SplFileObject;

    public function value(mixed $value): static;

    public function isExcluded(): bool;

    public function excluded(bool $excluded): static;
}
