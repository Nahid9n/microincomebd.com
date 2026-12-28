<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class JobAttachment extends Model
{
    protected $fillable = [
        'job_id', 'disk', 'path', 'original_name', 'mime', 'size',
    ];

    protected function casts(): array
    {
        return [
            'size' => 'integer',
        ];
    }

    public function job(): BelongsTo
    {
        return $this->belongsTo(MicroJob::class, 'job_id');
    }
}
