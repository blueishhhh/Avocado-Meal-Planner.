<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class AuthCheck
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    use Closure;

public function handle($request, Closure $next)
{
    if (!auth()->check()) {
        return response()->json([
            'message' => 'Unauthorized'
        ], 401);
    }

    return $next($request);
}
}
