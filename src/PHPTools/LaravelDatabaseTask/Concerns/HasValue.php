<?php

namespace PHPTools\LaravelDatabaseTask\Concerns;

use Filament\Support\Concerns\EvaluatesClosures;
use PHPTools\LaravelDatabaseTask\Helper;

trait HasValue
{
    use EvaluatesClosures;

    protected mixed $value = null;

    /**
     * Input :
     * asBoolean     => bool
     * asDatetime    => \DateTimeInterface
     * asFile        => \SplFileObject
     * asNumber      => int / array<int>
     * asQuery       => string
     * asSelect      => array<int | string>
     *
     * Ouput :
     * ArrayOutput   => array
     * FileOuput     => \SplFileObject
     * NullOutput    => null
     * TextOutput    => string
     *
     * ValidationResult :
     * NormalResult  => array
     *
     * @return null | bool | int | string | array | \DateTimeInterface | \SplFileObject
     */
    public function getValue(): null | bool | int | string | array | \DateTimeInterface | \SplFileObject
    {
        return $this->evaluate($this->value);
    }

    public function value(mixed $value): static
    {
        if (isset($this->value)) {
            throw new \RuntimeException('Value has already been set.');
        }

        $this->value = $value;

        return $this;
    }

    public function __toString(): string
    {
        return Helper::valueToString($this->getValue());
    }
}
