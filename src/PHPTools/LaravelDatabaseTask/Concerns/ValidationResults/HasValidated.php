<?php

namespace PHPTools\LaravelDatabaseTask\Concerns\ValidationResults;

trait HasValidated
{
    protected ?\DateTimeInterface $validatedAt = null;

    public function getValidatedAt(): ?\DateTimeInterface
    {
        return $this->validatedAt;
    }

    public function validatedAt(?\DateTimeInterface $validatedAt): static
    {
        $this->validatedAt = $validatedAt;

        return $this;
    }
}
