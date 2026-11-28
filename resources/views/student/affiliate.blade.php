@extends('layouts.app', ['title' => 'التسويق بالعمولة'])
@section('student')
<h1>برنامج التسويق بالعمولة</h1>
@if(! $affiliate)
    <div class="box stack">
        <p>انضم إلى برنامج المسوقين واحصل على عمولة {{ config('lms.affiliate.default_rate') }}% عن كل عملية شراء تتم عبر رابطك الخاص.</p>
        <form method="post" action="{{ route('student.affiliate.join') }}">@csrf
            <label class="checkbox"><input type="checkbox" name="terms" value="1" required> أوافق على شروط برنامج التسويق بالعمولة</label>
            <button class="btn">انضم الآن</button>
        </form>
    </div>
@else
    @if($affiliate->status !== 'active')<div class="alert info">حسابك كمسوق {{ $affiliate->status === 'pending' ? 'بانتظار موافقة الإدارة' : 'موقوف' }}.</div>@endif
    <div class="box stack">
        <div>رابط الإحالة الخاص بك:</div>
        <input type="text" readonly value="{{ $affiliate->referralUrl() }}" dir="ltr" onclick="this.select()">
        <div class="small muted">يمكنك إضافة ?ref={{ $affiliate->code }} إلى رابط أي دورة. نسبة عمولتك: {{ $affiliate->commission_rate }}%</div>
        @if($coupons->isNotEmpty())<div>أكواد الخصم المرتبطة بك: @foreach($coupons as $c)<b dir="ltr">{{ $c->code }}</b> @endforeach</div>@endif
    </div>
    <div class="stats section">
        <div class="stat"><b>{{ $affiliate->clicks }}</b>زيارة عبر رابطك</div>
        <div class="stat"><b>{{ money($affiliate->balance('pending')) }}</b>عمولات معلقة</div>
        <div class="stat"><b>{{ money($affiliate->balance('approved')) }}</b>مستحقة للصرف</div>
        <div class="stat"><b>{{ money($affiliate->balance('paid')) }}</b>تم صرفها</div>
    </div>
    <div class="table-wrap"><table>
        <tr><th>الطلب</th><th>المبلغ</th><th>النسبة</th><th>الحالة</th><th>التاريخ</th></tr>
        @forelse($commissions as $c)<tr><td>{{ $c->order->number }}</td><td>{{ money($c->amount) }}</td><td>{{ $c->rate }}%</td><td>{{ \App\Models\Commission::STATUSES[$c->status] }}</td><td>{{ $c->created_at->format('Y-m-d') }}</td></tr>
        @empty <tr><td colspan="5">لا توجد عمولات بعد.</td></tr> @endforelse
    </table></div>
    <form method="post" action="{{ route('student.affiliate.update') }}" class="box stack section">@csrf @method('put')
        <h3>بيانات صرف العمولات</h3>
        <div><label>الطريقة</label><input type="text" name="payout_method" value="{{ $affiliate->payout_method }}" placeholder="تحويل بنكي / PayPal ..."></div>
        <div><label>التفاصيل</label><textarea name="payout_details">{{ $affiliate->payout_details }}</textarea></div>
        <button class="btn">حفظ</button>
    </form>
@endif
@endsection
