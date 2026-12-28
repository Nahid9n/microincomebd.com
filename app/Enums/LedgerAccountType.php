<?php

namespace App\Enums;

enum LedgerAccountType: string
{
    case UserAvailable = 'user_available';
    case UserPending = 'user_pending';
    case UserLocked = 'user_locked';
    case JobEscrow = 'job_escrow';
    case GatewayClearing = 'gateway_clearing';
    case CommissionRevenue = 'commission_revenue';
    case FeeRevenue = 'fee_revenue';
    case ReferralExpense = 'referral_expense';
    case FxClearing = 'fx_clearing';
}
