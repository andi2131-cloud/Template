<?php

namespace App\Http\Middleware;

use App\Contracts\MenuAccessChecker;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class testing implements MenuAccessChecker
{
    public function allowsMenu(Authenticatable|\Illuminate\Contracts\Auth\Authenticatable $user): bool
    {
        return false;
    }

    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        return $next($request);
    }
}
