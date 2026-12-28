<?php

namespace Database\Factories;

use App\Models\PaymentMethod;
use App\Models\User;
use App\Models\Withdrawal;
use Illuminate\Database\Eloquent\Factories\Factory;

class WithdrawalFactory extends Factory
{
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'method_id' => fn (array $a) => PaymentMethod::factory()->create(['user_id' => $a['user_id']])->id,
            'gateway_id' => fn (array $a) => PaymentMethod::find($a['method_id'])->gateway_id,
            'currency_code' => 'BDT',
            'amount_minor' => fake()->numberBetween(10000, 100000),
            'status' => 'requested',
        ];
    }
}
