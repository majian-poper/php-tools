<?php

namespace PHPTools\LaravelDatabaseTask\Concerns\Input;

use Illuminate\Support\Traits\Conditionable;
use PHPTools\LaravelDatabaseTask\Concerns\HasValue;
use PHPTools\LaravelDatabaseTask\Concerns\InteractsWithBatchable;
use PHPTools\LaravelDatabaseTask\Enums\InputType;

trait AsSelect
{
    use Conditionable;
    use HasNaming;
    use HasType;
    use HasValidation;
    use HasValue {
        getValue as protected rawGetValue;
    }
    use InteractsWithBatchable;

    protected array | \Closure $options = [];

    public function getType(): InputType
    {
        return InputType::SELECT;
    }

    /**
     * @return array<int | string>
     */
    public function getValue(): array
    {
        $value = $this->rawGetValue();

        $value = match (true) {
            \is_array($value) && ! $value instanceof \SplFileObject => $value,
            \is_string($value) => \explode(',', $value),
            \is_int($value) => [$value],
            default => [],
        };

        return collect($value)
            ->filter(static fn($item): bool => \is_int($item) || \is_string($item))
            ->values()
            ->all();
    }

    public function asSelect(array | \Closure $options): static
    {
        $this->options = $options;

        return $this;
    }

    public function getOptions(): array
    {
        return (array) $this->evaluate($this->options);
    }
}
