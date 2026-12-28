<?php

namespace App\Models;

use App\Enums\EscrowStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EscrowAccount extends Model
{
    protected $fillable = [
        'job_id', 'ledger_account_id',
    ];

    protected function casts(): array
    {
        return [
            'funded_minor' => 'integer',
            'released_minor' => 'integer',
            'refunded_minor' => 'integer',
            'status' => EscrowStatus::class,
        ];
    }

    public function job(): BelongsTo
    {
        return $this->belongsTo(MicroJob::class, 'job_id');
    }

    public function ledgerAccount(): BelongsTo
    {
        return $this->belongsTo(LedgerAccount::class);
    }
}
