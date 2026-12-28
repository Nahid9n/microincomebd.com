<?php

namespace App\Policies;

use App\Enums\JobStatus;
use App\Models\MicroJob;
use App\Models\User;

class MicroJobPolicy
{
    public function update(User $user, MicroJob $job): bool
    {
        return $job->client_id === $user->id && $job->status === JobStatus::Draft;
    }

    public function delete(User $user, MicroJob $job): bool
    {
        return $this->update($user, $job) && ! $job->escrow()->exists();
    }
}
