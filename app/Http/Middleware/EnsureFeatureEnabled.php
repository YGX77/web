<?php

namespace App\Http\Middleware;

use App\Support\Features;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Returns 404 for any route that belongs to a feature switched off in Admin → الميزات. */
class EnsureFeatureEnabled
{
    public function __construct(private Features $features) {}

    public function handle(Request $request, Closure $next): Response
    {
        if ($this->features->blockingFeature($request)) {
            abort(404);
        }

        return $next($request);
    }
}
