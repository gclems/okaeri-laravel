<?php

namespace App\Domains\Domo\Resolvers\Entities;

use App\Domains\Domo\Models\Entities\LockState;
use App\Domains\Domo\Models\Entities\LockStatus;
use App\Models\DomoDevice;
use App\Models\DomoEntity;

final class LockStateResolver implements EntityResolver
{
    public function supports(DomoEntity $entity, DomoDevice $device): bool
    {
        return $entity->domain === 'lock' && $entity->state !== null;
    }

    public function resolve(DomoEntity $entity, DomoDevice $device): LockState
    {
        return new LockState(
            id: $entity->id,
            status: LockStatus::tryFrom($entity->state->value) ?? LockStatus::Unknown,
            changedBy: $entity->state->attributes['changed_by'] ?? null,
        );
    }
}
