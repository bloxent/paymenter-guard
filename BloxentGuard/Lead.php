<?php

namespace Paymenter\Extensions\Others\BloxentGuard;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Who still owes the second step and comes back to the first is led to it. */
final class Lead
{
    public function handle(Request $request, Closure $next): Response
    {
        return $request->isMethod('GET') && $request->routeIs('login') && ! $request->user() && Step::waiting() ? redirect()->route('bxguard.second') : $next($request);
    }
}
