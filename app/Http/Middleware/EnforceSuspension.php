<?php

namespace App\Http\Middleware;

use App\Support\Access;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Signs out anybody an administrator has suspended (users.is_banned / banned_until). It runs on
 * every web request, so a suspension takes effect on the next click.
 */
class EnforceSuspension
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = Auth::user();

        if (! $user || ! Access::isSuspended($user)) {
            return $next($request);
        }

        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        // Livewire requests cannot follow a redirect to a page; 419 makes it reload the page.
        if ($request->hasHeader('X-Livewire') || $request->expectsJson()) {
            abort(419);
        }

        return redirect()->route('login')->withErrors([
            'username' => 'Your access to the Procurement Plan System has been suspended. Please contact the system administrator.',
        ]);
    }
}
