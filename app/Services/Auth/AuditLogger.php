<?php

namespace App\Services\Auth;

use App\Models\AuditLog;
use App\Models\User;

class AuditLogger
{
    public function log(string $event, ?User $actor = null, array $values = []): void
    {
        AuditLog::create([
            'actor_id' => $actor?->id,
            'event' => $event,
            'new_values' => $values ?: null,
            'ip_address' => request()->ip(),
            'user_agent' => substr((string) request()->userAgent(), 0, 500),
        ]);
    }
}
