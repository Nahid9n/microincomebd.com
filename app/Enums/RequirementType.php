<?php

namespace App\Enums;

enum RequirementType: string
{
    case Text = 'text';
    case Screenshot = 'screenshot';
    case File = 'file';
}
