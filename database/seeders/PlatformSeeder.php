<?php

namespace Database\Seeders;

use App\Enums\LedgerAccountType;
use App\Models\CommissionSetting;
use App\Models\Currency;
use App\Models\LedgerAccount;
use App\Models\PaymentGateway;
use App\Models\PlatformSetting;
use Illuminate\Database\Seeder;

class PlatformSeeder extends Seeder
{
    public function run(): void
    {
        $settings = ['auto_approve_hours' => 72, 'earning_hold_days' => 3, 'dispute_window_hours' => 72];
        foreach ($settings as $key => $value) {
            PlatformSetting::firstOrCreate(['key' => $key], ['value' => $value, 'type' => 'integer']);
        }

        // 10% of the client's total.
        CommissionSetting::firstOrCreate(['category_id' => null, 'currency_code' => null], ['rate_bps' => 1000]);

        // code, name, driver, payout, currencies, active
        $gateways = [
            ['bkash', 'bKash', 'manual', true, ['BDT'], true],
            ['nagad', 'Nagad', 'manual', true, ['BDT'], true],
            ['rocket', 'Rocket', 'manual', true, ['BDT'], true],
            ['bank', 'Bank Transfer', 'manual', true, ['BDT', 'USD', 'EUR'], true],
            ['stripe', 'Stripe', 'stripe', false, ['USD', 'EUR'], false],
            ['paypal', 'PayPal', 'paypal', true, ['USD', 'EUR'], false],
        ];
        foreach ($gateways as [$code, $name, $driver, $payout, $currencies, $active]) {
            PaymentGateway::firstOrCreate(['code' => $code], [
                'name' => $name, 'driver' => $driver, 'supports_deposit' => true,
                'supports_payout' => $payout, 'currencies' => $currencies, 'is_active' => $active,
            ]);
        }

        // System ledger accounts. No cached balance: it is computed from entries.
        $system = [
            [LedgerAccountType::GatewayClearing, 'debit'],
            [LedgerAccountType::CommissionRevenue, 'credit'],
            [LedgerAccountType::FeeRevenue, 'credit'],
            [LedgerAccountType::ReferralExpense, 'debit'],
            [LedgerAccountType::FxClearing, 'credit'],
        ];
        foreach (Currency::pluck('code') as $currency) {
            foreach ($system as [$type, $side]) {
                LedgerAccount::firstOrCreate(
                    ['code' => "system:{$type->value}:{$currency}"],
                    ['type' => $type, 'currency_code' => $currency, 'normal_side' => $side],
                );
            }
        }
    }
}
