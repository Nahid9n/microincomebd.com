<?php

namespace App\Models;

use App\Enums\EntryDirection;
use App\Models\Concerns\AppendOnly;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LedgerEntry extends Model
{
    use AppendOnly;

    public const UPDATED_AT = null;

    protected $fillable = [
        'transaction_id', 'account_id', 'direction', 'amount_minor', 'currency_code', 'balance_after_minor',
    ];

    protected function casts(): array
    {
        return [
            'direction' => EntryDirection::class,
            'amount_minor' => 'integer',
            'balance_after_minor' => 'integer',
        ];
    }

    public function transaction(): BelongsTo
    {
        return $this->belongsTo(WalletTransaction::class, 'transaction_id');
    }

    public function account(): BelongsTo
    {
        return $this->belongsTo(LedgerAccount::class, 'account_id');
    }
}
