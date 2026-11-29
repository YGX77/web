<?php

namespace App\Http\Middleware;

use App\Models\Affiliate;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Stores the affiliate code from ?ref=CODE in a cookie so later purchases are credited. */
class TrackReferral
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        if (($code = $request->query('ref')) && feature('affiliates')) {
            $affiliate = Affiliate::where('code', $code)->where('status', 'active')->first();
            if ($affiliate && $request->cookie('ref') !== (string) $affiliate->id) {
                $affiliate->increment('clicks');
                $response->headers->setCookie(cookie('ref', (string) $affiliate->id, 60 * 24 * config('lms.affiliate.cookie_days')));
            }
        }

        return $response;
    }
}
