<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Currency extends Model
{
    protected $fillable = [
        'code', 'name', 'symbol', 'exponent', 'is_active',
    ];

    protected function casts(): array
    {
        return [
            'exponent' => 'integer',
            'is_active' => 'boolean',
        ];
    }
}
