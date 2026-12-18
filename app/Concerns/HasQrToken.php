<?php

namespace App\Concerns;

use Illuminate\Support\Str;

/**
 * Gives a model the token that its printed QR label points to.
 *
 * @property string $qr_token
 */
trait HasQrToken
{
    protected static function bootHasQrToken(): void
    {
        static::creating(function (self $model): void {
            $model->qr_token ??= self::newQrToken();
        });
    }

    public static function newQrToken(): string
    {
        return Str::lower((string) Str::ulid());
    }
}
