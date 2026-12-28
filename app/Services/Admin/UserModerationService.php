<?php

namespace App\Services\Admin;

use App\Enums\UserStatus;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class UserModerationService
{
    public function __construct(private AdminAudit $audit) {}

    public function setStatus(User $actor, User $target, UserStatus $status, string $reason): void
    {
        abort_if($actor->is($target), 403, 'You cannot change your own status.');
        abort_if($target->hasRole('super-admin'), 403, 'A super admin cannot be changed here.');
        abort_if($target->isStaff() && ! $actor->hasRole('super-admin'), 403);

        DB::transaction(function () use ($target, $status, $reason) {
            $target->forceFill(['status' => $status]);
            if ($status === UserStatus::Banned) {
                $target->forceFill(['remember_token' => Str::random(60)]);
                DB::table(config('session.table'))->where('user_id', $target->id)->delete();
            }
            $target->save();
            $this->audit->log("user.{$status->value}", $target, $reason);
        });
    }
}
