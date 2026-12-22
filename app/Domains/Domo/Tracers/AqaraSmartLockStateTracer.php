<?php

namespace App\Domains\Domo\Tracers;

use Illuminate\Support\Arr;

/**
 * Lock state (locked, unlocked, jammed, open...) along with who or what changed it.
 */
final class AqaraSmartLockStateTracer extends AqaraSmartLockEntityTracer
{
    protected function domain(): string
    {
        return 'lock';
    }

    protected function suffix(): string
    {
        return '';
    }

    public function tracedAttributes(array $attributes): array
    {
        return Arr::only($attributes, ['changed_by']);
    }
}
