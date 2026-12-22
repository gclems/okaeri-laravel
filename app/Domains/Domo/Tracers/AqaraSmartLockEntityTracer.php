<?php

namespace App\Domains\Domo\Tracers;

use App\Models\DomoDevice;
use App\Models\DomoEntity;
use Illuminate\Support\Str;

/**
 * Matches an entity of an Aqara Smart Lock U200 (Matter) by its domain and the
 * suffix of its local id. An empty suffix matches the device's sole entity of
 * the domain (e.g. the lock entity, which carries no suffix).
 */
abstract class AqaraSmartLockEntityTracer implements EntityTracer
{
    public const string MANUFACTURER = 'Aqara';

    public const string MODEL = 'Aqara Smart Lock U200';

    abstract protected function domain(): string;

    abstract protected function suffix(): string;

    public function supports(DomoEntity $entity, DomoDevice $device): bool
    {
        if ($device->manufacturer !== self::MANUFACTURER || $device->model !== self::MODEL) {
            return false;
        }

        if ($entity->domain !== $this->domain()) {
            return false;
        }

        return $this->suffix() === '' || Str::endsWith(Str::after($entity->ha_id, '.'), "_{$this->suffix()}");
    }
}
