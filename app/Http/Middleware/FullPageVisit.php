<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Symfony\Component\HttpFoundation\Response;

/**
 * For routes that render plain Blade views (not Inertia pages).
 *
 * When an Inertia <Link> visits one of these routes, Inertia expects a page
 * object back; getting HTML instead makes it show the response in a modal.
 * Telling Inertia to do a full browser visit makes the navigation normal.
 */
class FullPageVisit
{
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->header('X-Inertia')) {
            return Inertia::location($request->fullUrl());
        }

        return $next($request);
    }
}
