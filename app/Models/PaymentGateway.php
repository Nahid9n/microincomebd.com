<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PaymentGateway extends Model
{
    protected $fillable = [
        'code', 'name', 'driver', 'supports_deposit', 'supports_payout', 'currencies', 'limits', 'instructions', 'is_active',
    ];

    protected function casts(): array
    {
        return [
            'supports_deposit' => 'boolean',
            'supports_payout' => 'boolean',
            'currencies' => 'array',
            'limits' => 'array',
            'is_active' => 'boolean',
        ];
    }

    public function deposits(): HasMany
    {
        return $this->hasMany(Deposit::class, 'gateway_id');
    }

    public function withdrawals(): HasMany
    {
        return $this->hasMany(Withdrawal::class, 'gateway_id');
    }
}
