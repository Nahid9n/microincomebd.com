<?php

namespace App\Models;

use App\Enums\JobStatus;
use App\Enums\JobStatus as Status;
use App\Models\Concerns\HasPublicUlid;
use App\Models\Concerns\PresentsJob;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class MicroJob extends Model
{
    use HasFactory, HasPublicUlid, PresentsJob;

    protected $table = 'jobs';

    protected $fillable = [
        'client_id', 'category_id', 'title', 'slug', 'instructions', 'currency_code', 'reward_minor', 'slots_total', 'claim_minutes', 'expires_at',
    ];

    protected function casts(): array
    {
        return [
            'status' => JobStatus::class,
            'reward_minor' => 'integer',
            'fee_per_slot_minor' => 'integer',
            'commission_bps' => 'integer',
            'slots_total' => 'integer',
            'slots_taken' => 'integer',
            'slots_approved' => 'integer',
            'expires_at' => 'datetime',
        ];
    }

    public function client(): BelongsTo
    {
        return $this->belongsTo(User::class, 'client_id');
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function currency(): BelongsTo
    {
        return $this->belongsTo(Currency::class, 'currency_code', 'code');
    }

    public function countries(): BelongsToMany
    {
        return $this->belongsToMany(Country::class, 'job_country', 'job_id', 'country_code', 'id', 'iso2');
    }

    public function attachments(): HasMany
    {
        return $this->hasMany(JobAttachment::class, 'job_id');
    }

    public function requirements(): HasMany
    {
        return $this->hasMany(JobRequirement::class, 'job_id');
    }

    public function submissions(): HasMany
    {
        return $this->hasMany(JobSubmission::class, 'job_id');
    }

    public function escrow(): HasOne
    {
        return $this->hasOne(EscrowAccount::class, 'job_id');
    }

    /** Jobs this worker may see and take right now. The one definition of "open". */
    public function scopeOpenFor(Builder $query, User $worker): void
    {
        $query->where('status', Status::Active)
            ->where('client_id', '!=', $worker->id)
            ->whereColumn('slots_taken', '<', 'slots_total')
            ->where(fn ($q) => $q->whereNull('expires_at')->orWhere('expires_at', '>', now()))
            ->where(fn ($q) => $q->whereDoesntHave('countries')
                ->orWhereHas('countries', fn ($c) => $c->where('iso2', $worker->profile?->country_code)))
            ->whereDoesntHave('submissions', fn ($q) => $q->where('worker_id', $worker->id));
    }
}
