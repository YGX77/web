<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\User;
use App\Services\TwoFactorService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/** Second login step: 6-digit code from the authenticator app, or a recovery code. */
class TwoFactorChallengeController extends Controller
{
    public function __construct(private TwoFactorService $twoFactor) {}

    private function pendingUser(Request $request): ?User
    {
        $id = $request->session()->get('login.id');
        $at = $request->session()->get('login.at');
        if (! $id || ! $at || now()->timestamp - $at > 600) { // 10 minutes to complete the second step
            return null;
        }

        return User::find($id);
    }

    public function show(Request $request)
    {
        if (! $this->pendingUser($request)) {
            return redirect()->route('login');
        }

        return view('auth.two-factor-challenge');
    }

    public function verify(Request $request)
    {
        $user = $this->pendingUser($request);
        if (! $user) {
            return redirect()->route('login')->withErrors(['email' => 'انتهت مهلة التحقق، يرجى تسجيل الدخول مرة أخرى.']);
        }
        $request->validate(['code' => 'nullable|string', 'recovery_code' => 'nullable|string']);

        $ok = $request->filled('recovery_code')
            ? $this->twoFactor->useRecoveryCode($user, $request->recovery_code)
            : $this->twoFactor->verifyCode($user, (string) $request->code);

        if (! $ok) {
            return back()->withErrors(['code' => 'الرمز غير صحيح.']);
        }

        $remember = (bool) $request->session()->pull('login.remember', false);
        $request->session()->forget(['login.id', 'login.at']);
        Auth::login($user, $remember);
        $request->session()->regenerate();
        $request->session()->put('two_factor_passed', true);
        $user->forceFill(['last_login_at' => now()])->save();
        if ($request->filled('recovery_code')) {
            ActivityLog::record('2fa:recovery-code-used', $user);
        }

        return redirect()->intended($user->isStaff() ? route('admin.dashboard') : route('student.dashboard'));
    }
}
