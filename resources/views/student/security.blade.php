@extends('layouts.app', ['title' => 'الأمان والتحقق بخطوتين'])
@section('student')
<h1>الأمان والتحقق بخطوتين</h1>

@if($recoveryCodes)
    <div class="box stack" style="border-color: var(--primary)">
        <h3>رموز الاسترداد — احفظها الآن</h3>
        <p class="muted">استخدم أحد هذه الرموز للدخول إذا فقدت هاتفك. كل رمز يُستخدم مرة واحدة، ولن تظهر مرة أخرى.</p>
        <div class="recovery-codes" dir="ltr">@foreach($recoveryCodes as $code)<code>{{ $code }}</code>@endforeach</div>
        <div class="row">
            <button type="button" class="btn btn-ghost btn-sm" onclick="navigator.clipboard.writeText(@json(implode("\n", $recoveryCodes)))">نسخ الرموز</button>
            <button type="button" class="btn btn-ghost btn-sm" onclick="window.print()">طباعة</button>
        </div>
    </div>
@endif

<div class="box stack section">
    <div class="row between">
        <h2 style="margin:0">التحقق بخطوتين (2FA)</h2>
        @if($user->hasTwoFactorEnabled())<span class="status status-active">مفعّل</span>@elseif($pending)<span class="status status-pending">بانتظار التأكيد</span>@else<span class="status">غير مفعّل</span>@endif
    </div>
    <p class="muted">عند التفعيل يُطلب منك بعد كلمة المرور رمزٌ من 6 أرقام يولّده تطبيق المصادقة على هاتفك (Google Authenticator أو Microsoft Authenticator أو Authy).</p>

    @if($user->hasTwoFactorEnabled())
        <p>رموز الاسترداد المتبقية: <b>{{ $codesLeft }}</b></p>
        <div class="grid-2">
            <form method="post" action="{{ route('two-factor.recovery-codes') }}" class="stack">
                @csrf
                <label>إنشاء رموز استرداد جديدة</label>
                <input type="password" name="password" placeholder="كلمة المرور الحالية" required autocomplete="current-password">
                <button class="btn btn-ghost btn-sm">إنشاء رموز جديدة</button>
            </form>
            @unless($user->isStaff() && feature('two_factor_required_staff'))
                <form method="post" action="{{ route('two-factor.disable') }}" class="stack">
                    @csrf @method('delete')
                    <label>إيقاف التحقق بخطوتين</label>
                    <input type="password" name="password" placeholder="كلمة المرور الحالية" required autocomplete="current-password">
                    <button class="btn btn-danger btn-sm" data-confirm="إيقاف التحقق بخطوتين يقلل حماية حسابك. متابعة؟">إيقاف</button>
                </form>
            @endunless
        </div>
    @elseif($pending)
        <div class="grid-2">
            <div class="stack">
                <p><b>1.</b> افتح تطبيق المصادقة واختر «إضافة حساب» ثم امسح الرمز:</p>
                <div class="qr-box">{!! $qr !!}</div>
                <p class="small muted">أو أدخل المفتاح يدوياً:</p>
                <code dir="ltr" class="secret-key">{{ trim(chunk_split($secret, 4, ' ')) }}</code>
            </div>
            <form method="post" action="{{ route('two-factor.confirm') }}" class="stack">
                @csrf
                <p><b>2.</b> أدخل الرمز المكوّن من 6 أرقام الظاهر في التطبيق:</p>
                <input type="text" name="code" inputmode="numeric" autocomplete="one-time-code" maxlength="7" placeholder="123456" dir="ltr" required autofocus class="otp-input">
                <button class="btn">تأكيد وتفعيل</button>
            </form>
        </div>
    @else
        <form method="post" action="{{ route('two-factor.enable') }}" class="row">
            @csrf
            <input type="password" name="password" placeholder="أدخل كلمة المرور الحالية للمتابعة" required autocomplete="current-password" style="max-width:320px">
            <button class="btn">تفعيل التحقق بخطوتين</button>
        </form>
    @endif
</div>

<div class="box section">
    <h3>البريد الإلكتروني وكلمة المرور</h3>
    <p class="muted">يمكنك تغيير بريدك الإلكتروني وكلمة المرور من <a href="{{ route('student.profile') }}">الملف الشخصي</a>.</p>
</div>
@endsection
