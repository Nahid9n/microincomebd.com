<?php

namespace App\Services\Jobs;

use App\Exceptions\BusinessRuleException;
use App\Models\Currency;
use App\Models\MicroJob;
use App\Models\User;
use App\Support\Money;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/** Drafts only. Publishing moves money into escrow, so it arrives with the ledger. */
class JobDraftService
{
    public function save(User $client, array $data, ?MicroJob $job = null): MicroJob
    {
        return DB::transaction(function () use ($client, $data, $job) {
            $job ??= new MicroJob(['client_id' => $client->id]);
            // The escrow account of an earlier publish is tied to its currency.
            if ($job->exists && $job->currency_code !== $data['currency_code'] && $job->escrow()->exists()) {
                throw new BusinessRuleException('The currency cannot change after a job was published once.');
            }

            $exponent = Currency::where('code', $data['currency_code'])->value('exponent');

            $job->fill([
                'category_id' => $data['category_id'],
                'title' => $data['title'],
                'slug' => Str::slug($data['title']) ?: 'job',
                'instructions' => $data['instructions'],
                'currency_code' => $data['currency_code'],
                'reward_minor' => Money::toMinor($data['reward'], $exponent),
                'slots_total' => $data['slots_total'],
                'claim_minutes' => $data['claim_minutes'],
                'expires_at' => $data['expires_at'] ?? null,
            ])->save();

            $job->countries()->sync($data['countries'] ?? []); // none means worldwide

            $job->requirements()->delete();
            foreach (array_values($data['requirements']) as $sort => $requirement) {
                $job->requirements()->create($requirement + ['sort' => $sort]);
            }

            return $job;
        });
    }
}
