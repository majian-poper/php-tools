<?php

namespace PHPTools\LaravelDatabaseTask\Contracts;

interface ValidationResultInterface extends Batchable
{
    public function getValue(): array;

    public function value(mixed $value): static;

    public function getValidatedAt(): ?\DateTimeInterface;

    public function validatedAt(?\DateTimeInterface $validatedAt): static;
}
