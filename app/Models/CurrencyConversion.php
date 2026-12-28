<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CurrencyConversion extends Model
{
    protected $fillable = [
        'user_id', 'rate_id', 'from_code', 'to_code', 'from_amount_minor', 'to_amount_minor', 'debit_transaction_id', 'credit_transaction_id',
    ];

    protected function casts(): array
    {
        return [
            'from_amount_minor' => 'integer',
            'to_amount_minor' => 'integer',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function rate(): BelongsTo
    {
        return $this->belongsTo(ExchangeRate::class, 'rate_id');
    }
}
