<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SubmissionFile extends Model
{
    protected $fillable = [
        'revision_id', 'requirement_id', 'disk', 'path', 'mime', 'size', 'sha256',
    ];

    protected function casts(): array
    {
        return [
            'size' => 'integer',
        ];
    }

    public function revision(): BelongsTo
    {
        return $this->belongsTo(SubmissionRevision::class, 'revision_id');
    }

    public function requirement(): BelongsTo
    {
        return $this->belongsTo(JobRequirement::class, 'requirement_id');
    }
}
