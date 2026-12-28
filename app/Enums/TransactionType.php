<?php

namespace App\Enums;

enum TransactionType: string
{
    case Deposit = 'deposit';
    case EscrowFund = 'escrow_fund';
    case EscrowRelease = 'escrow_release';
    case EscrowRefund = 'escrow_refund';
    case EarningRelease = 'earning_release';
    case WithdrawalRequest = 'withdrawal_request';
    case WithdrawalPaid = 'withdrawal_paid';
    case WithdrawalReversal = 'withdrawal_reversal';
    case Fee = 'fee';
    case ReferralReward = 'referral_reward';
    case Conversion = 'conversion';
    case Reversal = 'reversal';
}
