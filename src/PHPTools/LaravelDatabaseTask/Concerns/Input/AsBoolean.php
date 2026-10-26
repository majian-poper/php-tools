<?php

namespace PHPTools\LaravelDatabaseTask\Concerns\Input;

use Illuminate\Support\Traits\Conditionable;
use PHPTools\LaravelDatabaseTask\Concerns\HasValue;
use PHPTools\LaravelDatabaseTask\Concerns\InteractsWithBatchable;
use PHPTools\LaravelDatabaseTask\Enums\InputType;

trait AsBoolean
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
        return InputType::BOOLEAN;
    }

    public function getValue(): bool
    {
        return (bool) $this->rawGetValue();
    }
}
