<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class PerformanceMonitor
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
   
public function handle($request, Closure $next)
{
    $start = microtime(true);

    $response = $next($request);

    $time = microtime(true) - $start;

    Log::info('Performance', [
        'url' => $request->fullUrl(),
        'time_ms' => $time * 1000
    ]);

    return $response;
}
}
