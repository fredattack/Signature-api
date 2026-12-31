<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class FansOpen
{
    /**
     * While the tab is off, nothing of it answers
     */
    public function handle(Request $request, Closure $next): Response
    {
        abort_unless(config()->boolean('fans.enabled'), 404);

        return $next($request);
    }
}
