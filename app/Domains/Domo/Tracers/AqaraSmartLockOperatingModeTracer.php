<?php

namespace App\Domains\Domo\Tracers;

/**
 * Operating mode, e.g. whether remote lock/unlock is allowed.
 */
final class AqaraSmartLockOperatingModeTracer extends AqaraSmartLockEntityTracer
{
    protected function domain(): string
    {
        return 'select';
    }

    protected function suffix(): string
    {
        return 'mode_de_fonctionnement';
    }

    public function tracedAttributes(array $attributes): array
    {
        return [];
    }
}
