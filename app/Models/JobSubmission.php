<?php

namespace App\Models;

use App\Enums\SubmissionStatus;
use App\Models\Concerns\HasPublicUlid;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;
use Illuminate\Database\Eloquent\Relations\HasOne;

class JobSubmission extends Model
{
    use HasFactory, HasPublicUlid;

    protected $fillable = [
        'job_id', 'worker_id',
    ];

    protected function casts(): array
    {
        return [
            'status' => SubmissionStatus::class,
            'claim_expires_at' => 'datetime',
            'submitted_at' => 'datetime',
            'review_due_at' => 'datetime',
            'release_at' => 'datetime',
        ];
    }

    public function job(): BelongsTo
    {
        return $this->belongsTo(MicroJob::class, 'job_id');
    }

    public function worker(): BelongsTo
    {
        return $this->belongsTo(User::class, 'worker_id');
    }

    public function revisions(): HasMany
    {
        return $this->hasMany(SubmissionRevision::class, 'submission_id');
    }

    public function dispute(): HasOne
    {
        return $this->hasOne(JobDispute::class, 'submission_id');
    }

    public function latestRevision(): HasOne
    {
        return $this->hasOne(SubmissionRevision::class, 'submission_id')->ofMany('number', 'max');
    }

    public function reviews(): HasManyThrough
    {
        return $this->hasManyThrough(SubmissionReview::class, SubmissionRevision::class, 'submission_id', 'revision_id');
    }
}
