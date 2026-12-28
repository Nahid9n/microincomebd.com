<?php

namespace Database\Factories;

use App\Models\JobSubmission;
use App\Models\MicroJob;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

class JobSubmissionFactory extends Factory
{
    public function definition(): array
    {
        return [
            'job_id' => MicroJob::factory(),
            'worker_id' => User::factory(),
            'status' => 'claimed',
            'claim_expires_at' => now()->addHour(),
        ];
    }
}
