<?php

namespace Database\Factories;

use App\Models\PaymentGateway;
use App\Models\PaymentMethod;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

class PaymentMethodFactory extends Factory
{
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'gateway_id' => fn () => PaymentGateway::where('supports_payout', true)->value('id'),
            'label' => 'Test account',
            'details' => ['account' => '01700000000'],
        ];
    }
}
