<?php

namespace App\Http\Requests;

use App\Domains\Domo\Models\Devices\DoorLock;
use App\Domains\Domo\Models\Entities\LockStatus;
use App\Domains\Domo\Resolvers\Devices\GeneralDeviceResolver;
use App\Models\DomoEntity;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ChangeDoorLockStateRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Only locking is accepted: the app has no authentication, so unlocking would
     * let anyone reaching it open the door.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'target_state' => [
                'required',
                Rule::enum(LockStatus::class)->only([LockStatus::Locked]),
                function (string $attribute, mixed $value, Closure $fail): void {
                    if (! $this->isRemotelyControllableLock()) {
                        $fail('This entity is not a remotely controllable lock.');
                    }
                },
            ],
        ];
    }

    private function isRemotelyControllableLock(): bool
    {
        /** @var DomoEntity $entity */
        $entity = $this->route('entity');
        $device = $entity->device;
        $deviceResolver = app(GeneralDeviceResolver::class);

        if ($device === null || ! $deviceResolver->supports($device)) {
            return false;
        }

        $doorLock = $deviceResolver->resolve($device);

        return $doorLock instanceof DoorLock
            && $doorLock->lock->id === $entity->id
            && $doorLock->isRemotelyControllable;
    }
}
