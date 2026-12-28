<?php

namespace App\Enums;

enum DepositStatus: string
{
    case Pending = 'pending';
    case Verified = 'verified';
    case Rejected = 'rejected';
    case Failed = 'failed';
}
