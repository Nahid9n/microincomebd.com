<?php

namespace App\Models;

use App\Enums\ReviewDecision;
use App\Models\Concerns\AppendOnly;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SubmissionReview extends Model
{
    use AppendOnly;

    public const UPDATED_AT = null;

    protected $fillable = [
        'revision_id', 'reviewer_id', 'decision', 'reason',
    ];

    protected function casts(): array
    {
        return [
            'decision' => ReviewDecision::class,
        ];
    }

    public function revision(): BelongsTo
    {
        return $this->belongsTo(SubmissionRevision::class, 'revision_id');
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewer_id');
    }
}
