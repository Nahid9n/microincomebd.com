<?php

namespace App\Models;

use App\Enums\RequirementType;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class JobRequirement extends Model
{
    protected $fillable = [
        'job_id', 'type', 'label', 'is_required', 'sort',
    ];

    protected function casts(): array
    {
        return [
            'type' => RequirementType::class,
            'is_required' => 'boolean',
        ];
    }

    public function job(): BelongsTo
    {
        return $this->belongsTo(MicroJob::class, 'job_id');
    }
}
