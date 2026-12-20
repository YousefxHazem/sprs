<?php

namespace App\Http\Middleware;

use App\Enums\Role;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Usage in routes: ->middleware('role:advisor,admin') */
class EnsureRole
{
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = $request->user();
        $allowed = array_map(fn ($r) => Role::from($r), $roles);
        abort_unless($user && $user->hasRole(...$allowed), 403, 'Your role does not have access to this page.');

        return $next($request);
    }
}
