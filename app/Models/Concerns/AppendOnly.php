<?php

namespace App\Models\Concerns;

use LogicException;

/** Model-level guard. The database triggers are the real enforcement. */
trait AppendOnly
{
    public static function bootAppendOnly(): void
    {
        static::updating(fn () => throw new LogicException(static::class.' is append-only.'));
        static::deleting(fn () => throw new LogicException(static::class.' is append-only.'));
    }
}
