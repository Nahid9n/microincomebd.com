<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SubmissionRevision extends Model
{
    protected $fillable = [
        'submission_id', 'number', 'text_proof',
    ];

    protected function casts(): array
    {
        return [
            'number' => 'integer',
        ];
    }

    public function submission(): BelongsTo
    {
        return $this->belongsTo(JobSubmission::class, 'submission_id');
    }

    public function files(): HasMany
    {
        return $this->hasMany(SubmissionFile::class, 'revision_id');
    }

    public function reviews(): HasMany
    {
        return $this->hasMany(SubmissionReview::class, 'revision_id');
    }
}
