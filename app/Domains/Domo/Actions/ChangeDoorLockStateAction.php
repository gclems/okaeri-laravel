<?php

namespace App\Domains\Domo\Actions;

use App\Domains\Domo\Models\Entities\LockStatus;
use App\Domains\HomeAssistant\HAWSClient;
use InvalidArgumentException;

final class ChangeDoorLockStateAction
{
    public function __construct(
        private readonly HAWSClient $hawsClient,
    ) {}

    /**
     * The target state is always explicit: a toggle based on a stale state could
     * unlock the door instead of locking it.
     */
    public function execute(string $entity_ha_id, LockStatus $targetState): void
    {
        $service = match ($targetState) {
            LockStatus::Locked => 'lock',
            LockStatus::Unlocked => 'unlock',
            default => throw new InvalidArgumentException("Invalid lock target state [{$targetState->value}]"),
        };

        $this->hawsClient->callService(
            'lock',
            $service,
            null,
            [
                'entity_id' => $entity_ha_id,
            ]
        );
    }
}
