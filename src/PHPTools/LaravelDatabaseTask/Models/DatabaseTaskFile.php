<?php

namespace PHPTools\LaravelDatabaseTask\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Support\Str;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

/**
 * @property-read string $client_original_name
 */
class DatabaseTaskFile extends Media
{
    protected function clientOriginalName(): Attribute
    {
        return Attribute::get(
            function (mixed $value, array $attributes): string {
                return $attributes['name'] . (filled($this->extension) ? ".{$this->extension}" : '');
            }
        );
    }

    public function getDownloadFilename(): string
    {
        return Str::isAscii($this->name) ? $this->client_original_name : $this->file_name;
    }
}
