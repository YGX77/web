<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\Affiliate;
use Illuminate\Http\Request;

class AffiliateController extends Controller
{
    public function index(Request $request)
    {
        $affiliate = $request->user()->affiliate;

        return view('student.affiliate', [
            'affiliate' => $affiliate,
            'commissions' => $affiliate?->commissions()->with('order')->latest()->get() ?? collect(),
            'coupons' => $affiliate ? \App\Models\Coupon::where('affiliate_id', $affiliate->id)->where('is_active', true)->get() : collect(),
        ]);
    }

    public function join(Request $request)
    {
        $request->validate(['terms' => 'accepted']);
        Affiliate::firstOrCreate(['user_id' => $request->user()->id], [
            'commission_rate' => config('lms.affiliate.default_rate'),
            'status' => config('lms.affiliate.auto_approve') ? 'active' : 'pending',
        ]);

        return back()->with('success', 'تم تسجيلك في برنامج التسويق بالعمولة.');
    }

    public function update(Request $request)
    {
        $affiliate = $request->user()->affiliate;
        abort_unless($affiliate, 404);
        $affiliate->update($request->validate(['payout_method' => 'nullable|max:255', 'payout_details' => 'nullable|max:2000']));

        return back()->with('success', 'تم حفظ بيانات الصرف.');
    }
}
