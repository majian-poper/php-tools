<?php

namespace PHPTools\LaravelDatabaseTask\Concerns\Input;

use Illuminate\Support\Traits\Conditionable;
use PHPTools\LaravelDatabaseTask\Concerns\HasValue;
use PHPTools\LaravelDatabaseTask\Concerns\InteractsWithBatchable;
use PHPTools\LaravelDatabaseTask\Enums\InputType;

trait AsNumber
{
    use Conditionable;
    use HasNaming;
    use HasType;
    use HasValidation;
    use HasValue {
        getValue as protected rawGetValue;
    }
    use InteractsWithBatchable;

    public function getType(): InputType
    {
        return InputType::NUMBER;
    }

    /**
     * @return int | array<int>
     */
    public function getValue(): int | array
    {
        $value = $this->rawGetValue();

        if (\is_int($item = $this->evaluateInt($value))) {
            return $item;
        }

        $value = match (true) {
            \is_array($value) => $value,
            \is_string($value) => \explode(',', $value),
            default => [],
        };

        return collect($value)
            ->map($this->evaluateInt(...))
            ->filter(fn($item) => \is_int($item))
            ->values()
            ->all();
    }

    protected function evaluateInt(mixed $value): ?int
    {
        $int = \filter_var($value, \FILTER_VALIDATE_INT);

        return $int !== false ? $int : null;
    }
}
