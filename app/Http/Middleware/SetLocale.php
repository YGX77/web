<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Picks the interface language: ?lang= → session → user preference → default. */
class SetLocale
{
    public function handle(Request $request, Closure $next): Response
    {
        $enabled = config('app.enabled_locales', ['ar']);
        $locale = $request->query('lang');
        if ($locale && in_array($locale, $enabled, true)) {
            $request->session()->put('locale', $locale);
        }
        $locale = $request->session()->get('locale', $request->user()?->locale ?? config('app.locale'));
        app()->setLocale(in_array($locale, $enabled, true) ? $locale : config('app.locale'));

        return $next($request);
    }
}
