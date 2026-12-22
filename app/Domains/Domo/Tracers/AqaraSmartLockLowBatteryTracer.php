<?php

namespace App\Domains\Domo\Tracers;

/**
 * Low battery alert. The battery level itself is traced by the BatteryTracer.
 */
final class AqaraSmartLockLowBatteryTracer extends AqaraSmartLockEntityTracer
{
    protected function domain(): string
    {
        return 'binary_sensor';
    }

    protected function suffix(): string
    {
        return 'batterie';
    }

    public function tracedAttributes(array $attributes): array
    {
        return [];
    }
}
