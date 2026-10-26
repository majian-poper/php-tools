<?php

namespace PHPTools\LaravelDatabaseTask\Models\Concerns;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use PHPTools\LaravelDatabaseTask\Facades\DatabaseTaskFacade;

/**
 * @mixin \Illuminate\Database\Eloquent\Model
 */
trait BelongsToTask
{
    public function task(): BelongsTo
    {
        return $this->belongsTo(DatabaseTaskFacade::taskModel(), 'database_task_id');
    }
}
