<?php

namespace App\Domains\Domo\Models\Devices;

use App\Domains\Domo\Models\Entities\Battery;
use App\Domains\Domo\Models\Entities\LockState;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript]
final class DoorLock extends Device
{
    public function __construct(
        int $id,
        string $name,
        bool $isActive,
        public readonly LockState $lock,
        public readonly bool $isRemotelyControllable,
        ?int $roomId = null,
        ?Battery $battery = null,
    ) {
        parent::__construct(
            id: $id,
            name: $name,
            isActive: $isActive,
            type: DeviceType::DoorLock,
            roomId: $roomId,
            battery: $battery,
        );
    }
}
