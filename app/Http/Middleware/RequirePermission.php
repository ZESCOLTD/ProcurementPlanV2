<?php

namespace App\Http\Middleware;

use App\Support\Access;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Route guard: `permission:users.view,users.manage` lets a person in when they hold any of them.
 */
class RequirePermission
{
    public function handle(Request $request, Closure $next, string ...$permissions): Response
    {
        abort_unless(Access::allowsAny($request->user(), ...$permissions), 403, 'You do not have permission to open this page.');

        return $next($request);
    }
}
