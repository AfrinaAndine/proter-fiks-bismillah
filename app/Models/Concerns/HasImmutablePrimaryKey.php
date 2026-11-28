<?php

namespace App\Models\Concerns;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\ValidationException;

/**
 * Mencegah perubahan primary key master data setelah record dibuat.
 * Dipakai untuk kode yang menjadi identitas tetap pada Master Data VOGILE.
 */
trait HasImmutablePrimaryKey
{
    public static function bootHasImmutablePrimaryKey(): void
    {
        static::updating(function (Model $model): void {
            $keyName = $model->getKeyName();

            if ($model->isDirty($keyName)) {
                throw ValidationException::withMessages([
                    $keyName => 'Kode master data tidak dapat diubah setelah data dibuat.',
                ]);
            }
        });
    }
}
