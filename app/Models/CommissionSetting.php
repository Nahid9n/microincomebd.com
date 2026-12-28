<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CommissionSetting extends Model
{
    protected $fillable = [
        'category_id', 'currency_code', 'rate_bps', 'fixed_minor', 'starts_at', 'ends_at',
    ];

    protected function casts(): array
    {
        return [
            'rate_bps' => 'integer',
            'fixed_minor' => 'integer',
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
        ];
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }
}
