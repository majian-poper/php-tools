<?php

namespace PHPTools\LaravelDatabaseTask\Concerns\Input;

use Carbon\CarbonImmutable;
use Illuminate\Support\Traits\Conditionable;
use PHPTools\LaravelDatabaseTask\Concerns\HasValue;
use PHPTools\LaravelDatabaseTask\Concerns\InteractsWithBatchable;
use PHPTools\LaravelDatabaseTask\Enums\InputType;

trait AsDateTime
{
    use Conditionable;
    use HasNaming;
    use HasType;
    use HasValidation;
    use HasValue {
        getValue as protected rawGetValue;
    }
    use InteractsWithBatchable;

    protected string | \Closure $dateDisplayFormat = 'Y-m-d';

    protected string | \Closure $datetimeDisplayFormat = 'Y-m-d H:i:s';

    protected bool | \Closure $hasTime = false;

    public function getType(): InputType
    {
        return InputType::DATETIME;
    }

    public function getValue(): \DateTimeInterface
    {
        $value = $this->rawGetValue();

        return match (true) {
            $value instanceof \DateTimeInterface => $value,
            \is_string($value) && filled($value) => CarbonImmutable::parse($value),
            default => throw new \RuntimeException('Unsupported value type for DateTime input'),
        };
    }

    public function asDateTime(bool | \Closure $hasTime = true): static
    {
        $this->hasTime = $hasTime;

        return $this;
    }

    public function hasTime(): bool
    {
        return (bool) $this->evaluate($this->hasTime);
    }

    public function dateDisplayFormat(string | \Closure $format): static
    {
        $this->dateDisplayFormat = $format;

        return $this;
    }

    public function datetimeDisplayFormat(string | \Closure $format): static
    {
        $this->datetimeDisplayFormat = $format;

        return $this;
    }

    public function getDisplayFormat(): string
    {
        return $this->hasTime()
            ? (string) $this->evaluate($this->datetimeDisplayFormat)
            : (string) $this->evaluate($this->dateDisplayFormat);
    }
}
