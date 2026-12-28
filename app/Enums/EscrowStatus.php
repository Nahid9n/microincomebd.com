<?php

namespace App\Enums;

enum EscrowStatus: string
{
    case Open = 'open';
    case Closed = 'closed';
}
