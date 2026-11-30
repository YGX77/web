<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Campaign;
use App\Models\Certificate;
use App\Models\Commission;
use App\Models\Course;
use App\Models\User;
use App\Services\CampaignService;
use App\Services\CertificateService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class ActionController extends Controller
{
    public function issueCertificate(Request $request, CertificateService $certificates)
    {
        $data = $request->validate(['user_id' => 'required|exists:users,id', 'course_id' => 'required|exists:courses,id', 'grade' => 'nullable|max:100']);
        $user = User::findOrFail($data['user_id']);
        $course = Course::findOrFail($data['course_id']);
        $existing = Certificate::where('user_id', $user->id)->where('course_id', $course->id)->whereNull('revoked_at')->first();
        if ($existing) {
            return back()->with('error', 'للمتدرب شهادة سارية لهذه الدورة: '.$existing->code);
        }
        $certificate = $certificates->issue($user, $course, $data['grade'] ?? null, $request->user()->id);
        ActivityLog::record('certificate:issue', $certificate);

        return back()->with('success', 'تم إصدار الشهادة '.$certificate->code);
    }

    public function revokeCertificate(Request $request, Certificate $certificate)
    {
        $certificate->update(['revoked_at' => now(), 'revoke_reason' => $request->input('reason')]);
        ActivityLog::record('certificate:revoke', $certificate);

        return back()->with('success', 'تم إلغاء الشهادة.');
    }

    public function sendCampaign(Campaign $campaign, CampaignService $service)
    {
        if ($campaign->status === 'sent') {
            return back()->with('error', 'تم إرسال هذه الحملة مسبقاً.');
        }
        $count = $service->send($campaign);
        ActivityLog::record('campaign:send', $campaign, ['recipients' => $count]);

        return back()->with('success', "تم إرسال الحملة إلى {$count} مستخدم.");
    }

    public function commissionStatus(Request $request, Commission $commission)
    {
        $status = $request->validate(['status' => 'required|in:approved,paid,cancelled'])['status'];
        $commission->update(['status' => $status, 'paid_at' => $status === 'paid' ? now() : $commission->paid_at]);

        return back()->with('success', 'تم تحديث حالة العمولة.');
    }

    /** Lost phone: removes 2FA so the user can log in with the password and enrol again. */
    public function resetTwoFactor(User $user, \App\Services\TwoFactorService $twoFactor)
    {
        $twoFactor->disable($user);
        ActivityLog::record('2fa:reset-by-admin', $user);

        return back()->with('success', 'تم إلغاء التحقق بخطوتين لهذا الحساب. يمكنه الدخول بكلمة المرور وإعادة التفعيل.');
    }

    /** Lets an administrator see the platform exactly as a learner does (support / QA). */
    public function impersonate(Request $request, User $user)
    {
        abort_if($user->isAdmin(), 403);
        ActivityLog::record('user:impersonate', $user);
        $request->session()->put('impersonator_id', $request->user()->id);
        Auth::login($user);

        return redirect()->route('student.dashboard');
    }

    public function stopImpersonating(Request $request)
    {
        $id = $request->session()->pull('impersonator_id');
        abort_unless($id, 403);
        Auth::loginUsingId($id);

        return redirect()->route('admin.dashboard');
    }
}
