<?php

namespace App\Domains\Domo\Models\Entities;

use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * States of a Home Assistant lock entity. Anything else (unavailable, unknown...)
 * is Unknown, so that a lock is never wrongly presented as locked or unlocked.
 */
#[TypeScript]
enum LockStatus: string
{
    case Locked = 'locked';
    case Locking = 'locking';
    case Unlocked = 'unlocked';
    case Unlocking = 'unlocking';
    case Open = 'open';
    case Opening = 'opening';
    case Jammed = 'jammed';
    case Unknown = 'unknown';
}
