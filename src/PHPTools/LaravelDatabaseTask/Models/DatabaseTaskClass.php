<?php

namespace PHPTools\LaravelDatabaseTask\Models;

use Illuminate\Database\Eloquent\Model;
use PHPTools\LaravelDatabaseTask\Contracts;
use Sushi\Sushi;

/**
 * @template T of Contracts\TaskInterface
 * @property string $md5
 * @property string $title
 * @property class-string<T> $task_class
 */
class DatabaseTaskClass extends Model
{
    use Sushi;

    public function getRows()
    {
        return collect(config('database-task.tasks.classes', []))
            ->map(
                static function (string $taskClass): ?array {
                    if (! \class_exists($taskClass) || ! \is_subclass_of($taskClass, Contracts\TaskInterface::class)) {
                        return null;
                    }

                    return [
                        'md5' => \md5($taskClass),
                        'title' => (new $taskClass)->getTitle(),
                        'task_class' => $taskClass,
                    ];
                }
            )
            ->filter()
            ->all();
    }
}
