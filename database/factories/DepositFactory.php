<?php

namespace Database\Factories;

use App\Models\Deposit;
use App\Models\PaymentGateway;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

class DepositFactory extends Factory
{
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'gateway_id' => fn () => PaymentGateway::where('supports_deposit', true)->value('id'),
            'currency_code' => 'BDT',
            'amount_minor' => fake()->numberBetween(10000, 500000),
            'status' => 'pending',
            'gateway_reference' => fake()->unique()->uuid(),
        ];
    }
}
