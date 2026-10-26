<?php

namespace PHPTools\LaravelDatabaseTask\Outputs;

use PHPTools\LaravelDatabaseTask\Concerns;
use PHPTools\LaravelDatabaseTask\Contracts;

class NullOutput implements Contracts\OutputInterface
{
    use Concerns\InteractsWithBatchable;

    /**
     * Null output does not support a value, so this method always returns null.
     */
    public function getValue(): null
    {
        return null;
    }

    public function value(mixed $value): static
    {
        return $this;
    }

    /**
     * Null output does not support expiration, so this method always returns null.
     */
    public function getExpiresAt(): null
    {
        return null;
    }

    public function expiresAt(?\DateTimeInterface $expiresAt): static
    {
        return $this;
    }

    public function __toString(): string
    {
        return '';
    }
}
