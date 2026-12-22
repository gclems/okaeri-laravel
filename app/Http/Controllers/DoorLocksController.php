<?php

namespace App\Http\Controllers;

use App\Domains\Domo\Actions\ChangeDoorLockStateAction;
use App\Domains\Domo\Models\Entities\LockStatus;
use App\Http\Requests\ChangeDoorLockStateRequest;
use App\Models\DomoEntity;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Response;

class DoorLocksController extends Controller
{
    public function changeState(
        ChangeDoorLockStateRequest $request,
        DomoEntity $entity,
        ChangeDoorLockStateAction $changeDoorLockStateAction
    ): JsonResponse {
        $changeDoorLockStateAction->execute(
            $entity->ha_id,
            $request->enum('target_state', LockStatus::class)
        );

        return response()->json(null, Response::HTTP_ACCEPTED);
    }
}
