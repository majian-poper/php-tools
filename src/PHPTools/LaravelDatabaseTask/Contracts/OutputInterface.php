<?php

namespace PHPTools\LaravelDatabaseTask\Contracts;

interface OutputInterface extends \Stringable, Batchable
{
    public function getValue(): null | string | array | \SplFileObject;

    public function value(mixed $value): static;

    public function getExpiresAt(): ?\DateTimeInterface;

    public function expiresAt(?\DateTimeInterface $expiresAt): static;
}
