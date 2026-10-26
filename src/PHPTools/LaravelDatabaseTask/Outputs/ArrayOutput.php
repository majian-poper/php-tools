<?php

namespace PHPTools\LaravelDatabaseTask\Outputs;

use PHPTools\LaravelDatabaseTask\Concerns;
use PHPTools\LaravelDatabaseTask\Contracts;

class ArrayOutput implements Contracts\OutputInterface
{
    use Concerns\HasValue {
        value as protected rawSetValue;
        getValue as protected rawGetValue;
    }
    use Concerns\InteractsWithBatchable;
    use Concerns\Output\HasExpires;

    public function value(mixed $array): static
    {
        if (\is_string($array)) {
            $array = \json_decode($array, true);
        }

        if (! \is_array($array)) {
            throw new \InvalidArgumentException('Value must be an array.');
        }

        $this->rawSetValue($array);

        return $this;
    }

    public function getValue(): array
    {
        return $this->rawGetValue() ?? [];
    }

    public function __toString(): string
    {
        return \json_encode($this->getValue());
    }
}
