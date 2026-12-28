<?php

namespace App\Models;

use App\Enums\TransactionType;
use App\Models\Concerns\AppendOnly;
use App\Models\Concerns\HasPublicUlid;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class WalletTransaction extends Model
{
    use HasPublicUlid, AppendOnly;

    public const UPDATED_AT = null;

    protected $fillable = [
        'type', 'idempotency_key', 'reference_type', 'reference_id', 'reverses_id', 'created_by', 'description',
    ];

    protected function casts(): array
    {
        return [
            'type' => TransactionType::class,
        ];
    }

    public function entries(): HasMany
    {
        return $this->hasMany(LedgerEntry::class, 'transaction_id');
    }

    public function reverses(): BelongsTo
    {
        return $this->belongsTo(self::class, 'reverses_id');
    }

    public function reference(): MorphTo
    {
        return $this->morphTo();
    }
}
