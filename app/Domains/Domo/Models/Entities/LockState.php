<?php

namespace App\Domains\Domo\Models\Entities;

use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript]
final class LockState extends Entity
{
    public function __construct(
        int $id,
        public readonly LockStatus $status,
        public readonly ?string $changedBy,
    ) {
        parent::__construct($id);
    }
}
