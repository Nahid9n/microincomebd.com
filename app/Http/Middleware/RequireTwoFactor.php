<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Staff accounts cannot use the panel until two-factor login is on. */
class RequireTwoFactor
{
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->user()->isStaff() && ! $request->user()->hasTwoFactor()) {
            return redirect()->route('two-factor.setup');
        }

        return $next($request);
    }
}
