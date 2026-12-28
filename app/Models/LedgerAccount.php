<?php

namespace App\Models;

use App\Enums\EntryDirection;
use App\Enums\LedgerAccountType;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class LedgerAccount extends Model
{
    protected $fillable = [
        'code', 'type', 'wallet_id', 'currency_code', 'normal_side',
    ];

    protected function casts(): array
    {
        return [
            'type' => LedgerAccountType::class,
            'normal_side' => EntryDirection::class,
            'balance_minor' => 'integer',
        ];
    }

    public function wallet(): BelongsTo
    {
        return $this->belongsTo(Wallet::class);
    }

    public function entries(): HasMany
    {
        return $this->hasMany(LedgerEntry::class, 'account_id');
    }
}
