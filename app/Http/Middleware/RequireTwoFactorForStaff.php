<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** When "2FA required for staff" is on, admin-panel users must enable 2FA before using the panel. */
class RequireTwoFactorForStaff
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        if ($user && feature('two_factor_required_staff') && $user->isStaff() && ! $user->hasTwoFactorEnabled()) {
            return redirect()->route('security')->with('error', 'يجب تفعيل التحقق بخطوتين لحسابك قبل استخدام لوحة الإدارة.');
        }

        return $next($request);
    }
}
