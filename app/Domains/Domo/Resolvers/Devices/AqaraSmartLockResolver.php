<?php

namespace App\Domains\Domo\Resolvers\Devices;

use App\Domains\Domo\Models\Devices\DoorLock;
use App\Domains\Domo\Resolvers\Entities\AqaraSmartLockRemoteControlResolver;
use App\Domains\Domo\Resolvers\Entities\BatteryResolver;
use App\Domains\Domo\Resolvers\Entities\EntityResolver;
use App\Domains\Domo\Resolvers\Entities\LockStateResolver;
use App\Domains\Domo\Tracers\AqaraSmartLockEntityTracer;
use App\Models\DomoDevice;
use App\Models\DomoEntity;

final class AqaraSmartLockResolver implements DeviceResolver
{
    public function __construct(
        private readonly LockStateResolver $lockStateResolver,
        private readonly AqaraSmartLockRemoteControlResolver $remoteControlResolver,
        private readonly BatteryResolver $batteryResolver,
    ) {}

    public function supports(DomoDevice $device): bool
    {
        return $device->manufacturer === AqaraSmartLockEntityTracer::MANUFACTURER
            && $device->model === AqaraSmartLockEntityTracer::MODEL
            && $this->findEntity($device, $this->lockStateResolver) !== null;
    }

    public function resolve(DomoDevice $device): DoorLock
    {
        $lockEntity = $this->findEntity($device, $this->lockStateResolver)
            ?? throw new \RuntimeException("No lock entity found for Aqara smart lock device [{$device->id}]");
        $remoteControlEntity = $this->findEntity($device, $this->remoteControlResolver);
        $batteryEntity = $this->findEntity($device, $this->batteryResolver);

        return new DoorLock(
            id: $device->id,
            name: $device->name,
            isActive: $device->is_active,
            lock: $this->lockStateResolver->resolve($lockEntity, $device),
            isRemotelyControllable: $remoteControlEntity === null
                || $this->remoteControlResolver->resolve($remoteControlEntity, $device)->value === true,
            roomId: $device->room?->id,
            battery: $batteryEntity === null ? null : $this->batteryResolver->resolve($batteryEntity, $device),
        );
    }

    private function findEntity(DomoDevice $device, EntityResolver $resolver): ?DomoEntity
    {
        return $device->entities->first(
            fn (DomoEntity $entity) => $entity->state !== null && $resolver->supports($entity, $device)
        );
    }
}
