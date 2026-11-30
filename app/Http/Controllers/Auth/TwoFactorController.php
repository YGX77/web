<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Services\TwoFactorService;
use Illuminate\Http\Request;

/** Account security page: enable / confirm / disable 2FA and manage recovery codes. */
class TwoFactorController extends Controller
{
    public function __construct(private TwoFactorService $twoFactor) {}

    public function show(Request $request)
    {
        $user = $request->user();
        $pending = $user->two_factor_secret && ! $user->two_factor_confirmed_at;

        return view('student.security', [
            'user' => $user,
            'pending' => $pending,
            'qr' => $pending ? $this->twoFactor->qrSvg($user) : null,
            'secret' => $pending ? $this->twoFactor->secret($user) : null,
            'recoveryCodes' => session('recovery_codes'),
            'codesLeft' => $user->hasTwoFactorEnabled() ? $this->twoFactor->recoveryCodesLeft($user) : 0,
        ]);
    }

    public function enable(Request $request)
    {
        $request->validate(['password' => 'required|current_password']);
        $this->twoFactor->begin($request->user());

        return back()->with('success', 'امسح رمز QR بتطبيق المصادقة ثم أدخل الرمز المكوّن من 6 أرقام لإكمال التفعيل.');
    }

    public function confirm(Request $request)
    {
        $request->validate(['code' => 'required|string']);
        $user = $request->user();
        abort_unless($user->two_factor_secret && ! $user->two_factor_confirmed_at, 422);

        if (! $this->twoFactor->verifyCode($user, $request->code)) {
            return back()->withErrors(['code' => 'الرمز غير صحيح. تأكد من ضبط وقت الهاتف وحاول مرة أخرى.']);
        }
        $codes = $this->twoFactor->confirm($user);
        $request->session()->put('two_factor_passed', true);
        ActivityLog::record('2fa:enabled', $user);

        return back()->with('success', 'تم تفعيل التحقق بخطوتين.')->with('recovery_codes', $codes);
    }

    public function disable(Request $request)
    {
        $request->validate(['password' => 'required|current_password']);
        $user = $request->user();
        if ($user->isStaff() && feature('two_factor_required_staff')) {
            return back()->with('error', 'التحقق بخطوتين إلزامي لفريق الإدارة ولا يمكن إيقافه.');
        }
        $this->twoFactor->disable($user);
        ActivityLog::record('2fa:disabled', $user);

        return back()->with('success', 'تم إيقاف التحقق بخطوتين.');
    }

    public function recoveryCodes(Request $request)
    {
        $request->validate(['password' => 'required|current_password']);
        abort_unless($request->user()->hasTwoFactorEnabled(), 422);

        return back()->with('success', 'تم إنشاء رموز استرداد جديدة؛ الرموز القديمة لم تعد صالحة.')
            ->with('recovery_codes', $this->twoFactor->regenerateRecoveryCodes($request->user()));
    }
}
