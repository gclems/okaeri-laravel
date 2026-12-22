<?php

namespace App\Domains\Domo\Resolvers\Entities;

use App\Domains\Domo\Models\Entities\BooleanValue;
use App\Models\DomoDevice;
use App\Models\DomoEntity;

/**
 * Whether the lock's operating mode allows it to be controlled remotely.
 */
final class AqaraSmartLockRemoteControlResolver extends SlugSuffixEntityResolver
{
    protected function domain(): string
    {
        return 'select';
    }

    protected function suffix(): string
    {
        return 'mode_de_fonctionnement';
    }

    public function resolve(DomoEntity $entity, DomoDevice $device): BooleanValue
    {
        return new BooleanValue(
            id: $entity->id,
            value: $entity->state->value !== 'no_remote_lock_unlock',
        );
    }
}
