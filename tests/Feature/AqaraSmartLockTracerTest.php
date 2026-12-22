<?php

use App\Domains\Domo\Actions\UpdateDomoEntityStates;
use App\Domains\Domo\Events\DomoEntityEventsUpdated;
use App\Domains\Domo\Events\DomoEntityStatesUpdated;
use App\Domains\Domo\Events\DomoEntityStateUpdated;
use App\Domains\Domo\Tracers\AqaraSmartLockActuatorTracer;
use App\Domains\Domo\Tracers\AqaraSmartLockLowBatteryTracer;
use App\Domains\Domo\Tracers\AqaraSmartLockOperatingModeTracer;
use App\Domains\Domo\Tracers\AqaraSmartLockStateTracer;
use App\Domains\Domo\Tracers\BatteryTracer;
use App\Domains\Domo\Tracers\GeneralEntityTracer;
use App\Models\DomoDevice;
use App\Models\DomoEntity;
use App\Models\DomoEntityEvent;
use Illuminate\Support\Facades\Event;

beforeEach(function () {
    Event::fake([DomoEntityEventsUpdated::class, DomoEntityStateUpdated::class, DomoEntityStatesUpdated::class]);

    $this->device = DomoDevice::factory()->create([
        'manufacturer' => 'Aqara',
        'model' => 'Aqara Smart Lock U200',
    ]);

    $this->entities = collect([
        'lock.aqara_smart_lock_u200',
        'binary_sensor.aqara_smart_lock_u200_actionneur',
        'binary_sensor.aqara_smart_lock_u200_batterie',
        'button.aqara_smart_lock_u200_identifier',
        'number.aqara_smart_lock_u200_limite_de_codes_incorrects',
        'select.aqara_smart_lock_u200_mode_de_fonctionnement',
        'sensor.aqara_smart_lock_u200_batterie',
        'sensor.aqara_smart_lock_u200_tension_de_la_batterie',
        'switch.aqara_smart_lock_u200_verrouillage_en_une_touche',
        'update.aqara_smart_lock_u200_micrologiciel',
    ])->mapWithKeys(fn (string $haId) => [$haId => DomoEntity::factory()->create([
        'ha_id' => $haId,
        'ha_device_id' => $this->device->ha_id,
        'platform' => 'matter',
    ])]);
});

it('finds the tracer of each tracked lock entity', function (string $haId, ?string $tracer) {
    $found = app(GeneralEntityTracer::class)->findTracer($this->entities[$haId]);

    expect($found === null ? null : $found::class)->toBe($tracer);
})->with([
    ['lock.aqara_smart_lock_u200', AqaraSmartLockStateTracer::class],
    ['binary_sensor.aqara_smart_lock_u200_actionneur', AqaraSmartLockActuatorTracer::class],
    ['binary_sensor.aqara_smart_lock_u200_batterie', AqaraSmartLockLowBatteryTracer::class],
    ['select.aqara_smart_lock_u200_mode_de_fonctionnement', AqaraSmartLockOperatingModeTracer::class],
    ['sensor.aqara_smart_lock_u200_batterie', BatteryTracer::class],
    ['button.aqara_smart_lock_u200_identifier', null],
    ['number.aqara_smart_lock_u200_limite_de_codes_incorrects', null],
    ['sensor.aqara_smart_lock_u200_tension_de_la_batterie', null],
    ['switch.aqara_smart_lock_u200_verrouillage_en_une_touche', null],
    ['update.aqara_smart_lock_u200_micrologiciel', null],
]);

it('records lock state changes with who changed it', function () {
    $updateState = fn (string $value, string $changedBy) => app(UpdateDomoEntityStates::class)->execute([[
        'entity_id' => 'lock.aqara_smart_lock_u200',
        'state' => $value,
        'attributes' => ['changed_by' => $changedBy, 'friendly_name' => 'Aqara Smart Lock U200', 'supported_features' => 0],
        'last_updated' => now()->toIso8601String(),
    ]]);

    $updateState('locked', 'Unspecified');
    $this->travel(1)->minutes();
    $updateState('unlocked', 'Keypad');

    expect(DomoEntityEvent::orderBy('id')->get(['value', 'attributes'])->toArray())->toBe([
        ['value' => 'locked', 'attributes' => ['changed_by' => 'Unspecified']],
        ['value' => 'unlocked', 'attributes' => ['changed_by' => 'Keypad']],
    ]);
});

it('does not trace lock entities of another device model', function () {
    $this->device->forceFill(['model' => 'Aqara Smart Lock U300'])->save();

    expect(app(GeneralEntityTracer::class)->findTracer($this->entities['lock.aqara_smart_lock_u200']->fresh()))->toBeNull();
});
