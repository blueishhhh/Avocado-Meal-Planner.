<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class LogRequests
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
   
public function handle($request, Closure $next)
{
    Log::info('Request Started', [
        'url' => $request->fullUrl(),
        'user_id' => auth()->id(),
        'method' => $request->method()
    ]);

    $response = $next($request);

    Log::info('Request Ended');

    return $response;
}
}
