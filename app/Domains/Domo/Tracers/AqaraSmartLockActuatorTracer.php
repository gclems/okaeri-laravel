<?php

namespace App\Domains\Domo\Tracers;

/**
 * Whether the lock actuator is enabled.
 */
final class AqaraSmartLockActuatorTracer extends AqaraSmartLockEntityTracer
{
    protected function domain(): string
    {
        return 'binary_sensor';
    }

    protected function suffix(): string
    {
        return 'actionneur';
    }

    public function tracedAttributes(array $attributes): array
    {
        return [];
    }
}
