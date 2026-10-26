<?php

namespace PHPTools\LaravelDatabaseTask\ValidationResults;

use PHPTools\LaravelDatabaseTask\Concerns;
use PHPTools\LaravelDatabaseTask\Contracts;

class NormalResult implements Contracts\ValidationResultInterface
{
    use Concerns\HasValue {
        value as protected rawValue;
        getValue as protected rawGetValue;
    }
    use Concerns\InteractsWithBatchable;
    use Concerns\ValidationResults\HasValidated;

    public function value(mixed $array): static
    {
        if (! is_array($array)) {
            throw new \InvalidArgumentException('Value must be an array.');
        }

        return $this->rawValue($array);
    }

    public function getValue(): array
    {
        return $this->rawGetValue();
    }
}
