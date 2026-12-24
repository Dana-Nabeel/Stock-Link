<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Spec 4.0 "Language": Arabic unless Accept-Language prefers English. */
final class SetRequestLanguage
{
    public function handle(Request $request, Closure $next): Response
    {
        $preferred = $request->getPreferredLanguage(['ar', 'en']);
        app()->setLocale($request->headers->has('Accept-Language') && $preferred === 'en' ? 'en' : 'ar');

        return $next($request);
    }
}
