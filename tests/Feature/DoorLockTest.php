<?php

use Amp\Websocket\Client\WebsocketConnection;
use Amp\Websocket\Client\WebsocketConnector;
use Amp\Websocket\WebsocketMessage;
use App\Domains\Domo\Actions\GenerateDomoDeviceProjectionFromStateAction;
use App\Domains\Domo\Events\DeviceUpdated;
use App\Domains\Domo\Models\Devices\DoorLock;
use App\Models\DomoDevice;
use App\Models\DomoEntity;
use App\Models\DomoEntityState;
use Illuminate\Support\Facades\Event;

use function Amp\Websocket\Client\websocketConnector;
use function Pest\Laravel\mock;

/**
 * @param  array<string, string>  $states
 */
function createDoorLock(array $states = []): DomoDevice
{
    $device = DomoDevice::factory()->create([
        'manufacturer' => 'Aqara',
        'model' => 'Aqara Smart Lock U200',
    ]);

    collect([
        'lock.aqara_smart_lock_u200' => 'unlocked',
        'binary_sensor.aqara_smart_lock_u200_batterie' => 'off',
        'select.aqara_smart_lock_u200_mode_de_fonctionnement' => 'normal',
        'sensor.aqara_smart_lock_u200_batterie' => '66',
        ...$states,
    ])->each(function (string $value, string $haId) use ($device) {
        DomoEntity::factory()->create(['ha_id' => $haId, 'ha_device_id' => $device->ha_id, 'platform' => 'matter']);
        DomoEntityState::forceCreate([
            'ha_entity_id' => $haId,
            'value' => $value,
            'attributes' => str_starts_with($haId, 'lock.') ? ['changed_by' => 'Keypad'] : [],
        ]);
    });

    return $device;
}

function lockEntity(): DomoEntity
{
    return DomoEntity::query()->firstWhere('ha_id', 'lock.aqara_smart_lock_u200');
}

/**
 * Any connection to Home Assistant is replaced, so no test can reach the real lock.
 *
 * @param  list<array<string, mixed>>  $sent
 */
function fakeHomeAssistant(array &$sent): void
{
    $responses = [
        ['type' => 'auth_required'],
        ['type' => 'auth_ok'],
        ['type' => 'result', 'id' => 1, 'success' => true],
    ];

    $connection = mock(WebsocketConnection::class);
    $connection->allows('receive')->andReturnUsing(function () use (&$responses) {
        return WebsocketMessage::fromText(json_encode(array_shift($responses)));
    });
    $connection->allows('sendText')->andReturnUsing(function (string $payload) use (&$sent) {
        $sent[] = json_decode($payload, true);
    });
    $connection->allows('isClosed')->andReturn(false);
    $connection->allows('close');

    $connector = mock(WebsocketConnector::class);
    $connector->allows('connect')->andReturn($connection);

    websocketConnector($connector);
}

beforeEach(function () {
    $this->sent = [];
    fakeHomeAssistant($this->sent);
});

it('projects the lock with its state, battery and remote control', function () {
    $device = createDoorLock();

    $this->getJson(route('domo-projections.get'))
        ->assertSuccessful()
        ->assertJsonCount(1, 'doorLocks')
        ->assertJsonPath('doorLocks.0.id', $device->id)
        ->assertJsonPath('doorLocks.0.type', 'door_lock')
        ->assertJsonPath('doorLocks.0.lock', ['id' => lockEntity()->id, 'status' => 'unlocked', 'changedBy' => 'Keypad'])
        ->assertJsonPath('doorLocks.0.battery.value', 66)
        ->assertJsonPath('doorLocks.0.isRemotelyControllable', true);
});

it('maps Home Assistant lock states', function (string $value, string $status) {
    createDoorLock(['lock.aqara_smart_lock_u200' => $value]);

    $this->getJson(route('domo-projections.get'))->assertJsonPath('doorLocks.0.lock.status', $status);
})->with([
    ['locked', 'locked'],
    ['locking', 'locking'],
    ['jammed', 'jammed'],
    ['unavailable', 'unknown'],
    ['unknown', 'unknown'],
]);

it('broadcasts the lock when its state changes', function () {
    Event::fake([DeviceUpdated::class]);
    createDoorLock();

    app(GenerateDomoDeviceProjectionFromStateAction::class)->execute(lockEntity()->state);

    Event::assertDispatched(DeviceUpdated::class, fn (DeviceUpdated $event) => $event->device instanceof DoorLock);
});

it('ignores state changes of devices without a projection', function () {
    Event::fake([DeviceUpdated::class]);
    $entity = DomoEntity::factory()->domain('switch')->create();
    $state = DomoEntityState::forceCreate(['ha_entity_id' => $entity->ha_id, 'value' => 'on', 'attributes' => []]);

    app(GenerateDomoDeviceProjectionFromStateAction::class)->execute($state);

    Event::assertNotDispatched(DeviceUpdated::class);
});

it('locks the door through Home Assistant', function () {
    createDoorLock();

    $this->postJson(route('door-locks.changeState', lockEntity()), ['target_state' => 'locked'])->assertAccepted();

    expect($this->sent)->toHaveCount(2)
        ->and($this->sent[1])->toBe([
            'type' => 'call_service',
            'domain' => 'lock',
            'service' => 'lock',
            'target' => ['entity_id' => 'lock.aqara_smart_lock_u200'],
            'id' => 1,
        ]);
});

it('only accepts locking', function (?string $targetState) {
    createDoorLock();

    $this->postJson(route('door-locks.changeState', lockEntity()), ['target_state' => $targetState])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('target_state');

    expect($this->sent)->toBeEmpty();
})->with(['unlocked', 'open', 'jammed', 'toggle', null]);

it('refuses to control a lock whose mode forbids it', function () {
    createDoorLock(['select.aqara_smart_lock_u200_mode_de_fonctionnement' => 'no_remote_lock_unlock']);

    $this->postJson(route('door-locks.changeState', lockEntity()), ['target_state' => 'locked'])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('target_state');

    expect($this->sent)->toBeEmpty();
});

it('refuses entities that are not a lock', function () {
    createDoorLock();
    $battery = DomoEntity::query()->firstWhere('ha_id', 'sensor.aqara_smart_lock_u200_batterie');

    $this->postJson(route('door-locks.changeState', $battery), ['target_state' => 'locked'])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('target_state');

    expect($this->sent)->toBeEmpty();
});
