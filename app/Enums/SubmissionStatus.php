<?php

namespace App\Enums;

enum SubmissionStatus: string
{
    case Claimed = 'claimed';
    case Submitted = 'submitted';
    case RevisionRequested = 'revision_requested';
    case Approved = 'approved';
    case Rejected = 'rejected';
    case Expired = 'expired';
}
