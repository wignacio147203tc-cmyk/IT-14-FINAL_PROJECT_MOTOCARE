<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/** Role-based access control: route('...')->middleware('role:Admin,Mechanic') */
class EnsureRole
{
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = $request->user();

        if (! $user || ! $user->is_active) {
            Auth::logout();

            return redirect()->route('login')->withErrors(['email' => 'Your account is inactive.']);
        }

        abort_unless(in_array($user->role, $roles, true), 403, 'You do not have access to this page.');

        return $next($request);
    }
}
