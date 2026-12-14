<?php

namespace App\Models\Concerns;

use App\Support\BilingualName;

/**
 * Keeps the plain name of a record that may be written in Arabic alone.
 *
 * Runs on every save rather than in one form, so a course or a category written
 * by a seeder, a test or a console command is named the same way as one written
 * on the page. A save that touches neither name is left alone, so a model read
 * with a narrow select cannot blank a name it never loaded.
 */
trait KeepsAPlainName
{
    protected static function bootKeepsAPlainName(): void
    {
        static::saving(function ($model) {
            if ($model->exists && ! $model->isDirty(['name', 'name_ar'])) {
                return;
            }

            [$model->name, $model->name_ar] = BilingualName::settle($model->name, $model->name_ar);
        });
    }
}
