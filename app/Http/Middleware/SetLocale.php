<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class SetLocale
{
    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $header = (string) $request->header('Accept-Language', 'ar');
        $locale = strtolower(substr($header, 0, 2));
        if (! in_array($locale, ['ar', 'en'])) {
            $locale = 'ar';
        }
        app()->setLocale($locale);

        return $next($request);
    }
}
