<?php

namespace App\Exceptions;

use RuntimeException;

/** A rule the user can understand ("not enough balance"). Shown on the page they came from. */
class BusinessRuleException extends RuntimeException
{
    public function render($request)
    {
        return back()->withInput()->withErrors(['rule' => $this->getMessage()]);
    }
}
