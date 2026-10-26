<?php

namespace PHPTools\LaravelDatabaseTask\Enums;

enum TaskStatus: string
{
    use Concerns\HasLabel;

    case CREATED = 'created';

    case VALIDATING = 'validating';

    case VALIDATED = 'validated';

    case REQUESTED = 'requested';

    case READY = 'ready';

    case PROCESSING = 'processing';

    case PROCESSED = 'processed';

    case FAILED = 'failed';

    public function getFilamentColor(): string
    {
        return match ($this) {
            static::CREATED => 'gray',
            static::VALIDATING => 'info',
            static::VALIDATED => 'success',
            static::REQUESTED => 'warning',
            static::READY => 'info',
            static::PROCESSING => 'primary',
            static::PROCESSED => 'success',
            static::FAILED => 'danger',
        };
    }

    public function transitions(): array
    {
        return match ($this) {
            static::CREATED => [static::VALIDATING, static::FAILED],
            static::VALIDATING => [static::VALIDATED, static::FAILED],
            static::VALIDATED => [static::REQUESTED, static::FAILED],
            static::REQUESTED => [static::READY, static::FAILED],
            static::READY => [static::PROCESSING, static::FAILED],
            static::PROCESSING => [static::PROCESSED, static::FAILED],
            static::PROCESSED => [],
            static::FAILED => [],
        };
    }

    public function canTransitionTo(self $status): bool
    {
        return \in_array($status, $this->transitions());
    }
}
