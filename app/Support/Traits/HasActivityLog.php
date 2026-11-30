<?php

namespace App\Support\Traits;

use App\Services\Access\ActivityLogger;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

trait HasActivityLog
{
    public static function bootHasActivityLog(): void
    {
        foreach (['created', 'updated', 'deleted'] as $event) {
            static::$event(function (Model $model) use ($event): void {
                $prefix = Str::snake(class_basename($model));
                $properties = match ($event) {
                    'updated' => [
                        'old' => array_intersect_key($model->getOriginal(), $model->getChanges()),
                        'new' => $model->getChanges(),
                    ],
                    'created' => ['new' => $model->getAttributes()],
                    'deleted' => ['old' => $model->getAttributes()],
                };

                app(ActivityLogger::class)->log("{$prefix}.{$event}", $model, $properties);
            });
        }
    }
}
