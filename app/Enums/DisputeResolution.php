<?php

namespace App\Enums;

enum DisputeResolution: string
{
    case WorkerPaid = 'worker_paid';
    case ClientUpheld = 'client_upheld';
}
