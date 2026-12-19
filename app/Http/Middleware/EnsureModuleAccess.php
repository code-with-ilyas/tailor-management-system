<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Per-module authorization: the sidebar permission map (User::canAccessModule)
 * is enforced on the server, not just hidden in the UI.
 * Usage: ->middleware('module:payments')
 */
class EnsureModuleAccess
{
    public function handle(Request $request, Closure $next, string $module): Response
    {
        $user = $request->user();

        if (!$user) {
            return redirect()->route('login');
        }

        if (!$user->canAccessModule($module)) {
            abort(403, 'You do not have permission to access this module.');
        }

        return $next($request);
    }
}
