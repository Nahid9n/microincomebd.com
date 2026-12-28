<?php

namespace App\Services\Admin;

use App\Models\AdminLog;
use Illuminate\Database\Eloquent\Model;

class AdminAudit
{
    public function log(string $action, ?Model $target = null, ?string $reason = null): void
    {
        AdminLog::create([
            'admin_id' => auth()->id(),
            'action' => $action,
            'target_type' => $target?->getMorphClass(),
            'target_id' => $target?->getKey(),
            'reason' => $reason,
            'ip_address' => request()->ip(),
        ]);
    }
}
