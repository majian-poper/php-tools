<?php

namespace PHPTools\LaravelDatabaseTask\Concerns\Output;

trait HasExpires
{
    protected ?\DateTimeInterface $expiresAt = null;

    public function getExpiresAt(): ?\DateTimeInterface
    {
        return $this->expiresAt;
    }

    public function expiresAt(?\DateTimeInterface $expiresAt): static
    {
        $this->expiresAt = $expiresAt;

        return $this;
    }
}
