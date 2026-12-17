<?php

namespace App\Http\Middleware;

use App\Providers\RouteServiceProvider;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class RedirectIfAuthenticated
{
    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next, string ...$guards): Response
    {
        $isLoggedIn = collect($guards ?: [null])
            ->contains(fn (?string $guard) => Auth::guard($guard)->check());

        return $isLoggedIn ? redirect(RouteServiceProvider::HOME) : $next($request);
    }
}
