@extends('layouts.admin', ['title' => 'الإعدادات'])
@section('content')
<form method="post" action="{{ route('admin.settings.update') }}" class="box">
    @csrf @method('put')
    @foreach($groups as $group => $fields)
        <h3 class="form-heading">{{ $group }}</h3>
        <div class="form-grid">
            @foreach($fields as $key => [$label, $type])
                <div @class(['full' => $type === 'textarea'])>
                    <label>{{ $label }}</label>
                    @if($type === 'textarea')<textarea name="{{ $key }}">{{ old($key, $values[$key] ?? '') }}</textarea>
                    @else<input type="text" name="{{ $key }}" value="{{ old($key, $values[$key] ?? '') }}">@endif
                </div>
            @endforeach
        </div>
    @endforeach
    <p><button class="btn">حفظ الإعدادات</button></p>
</form>

<div class="box section">
    <h2>النسخ الاحتياطي</h2>
    <p class="muted">تُنشأ نسخة احتياطية تلقائياً يومياً (قاعدة البيانات + الملفات المرفوعة) ويُحتفظ بآخر {{ config('lms.backup.keep') }} نسخة. يُنصح بنسخها دورياً إلى تخزين خارجي.</p>
    <form method="post" action="{{ route('admin.settings.backup') }}">@csrf<button class="btn btn-outline">إنشاء نسخة الآن</button></form>
    <ul>@foreach($backups as $file)<li><a href="{{ route('admin.settings.backups.download', basename($file)) }}">{{ basename($file) }}</a></li>@endforeach</ul>
</div>

<div class="box section">
    <h2>إعدادات الخادم (ملف .env)</h2>
    <ul class="small">
        <li>بوابات الدفع المفعلة: <code>PAYMENT_GATEWAYS={{ implode(',', config('lms.gateways')) }}</code> — مفاتيح Stripe: <code>STRIPE_SECRET</code></li>
        <li>واتساب: <code>WHATSAPP_TOKEN</code> و <code>WHATSAPP_PHONE_NUMBER_ID</code> — الحالة: {{ config('services.whatsapp.token') ? 'مفعل' : 'غير مفعل (تُسجل الرسائل في السجل)' }}</li>
        <li>البريد: <code>MAIL_MAILER={{ config('mail.default') }}</code></li>
        <li>اللغات المفعلة: <code>APP_ENABLED_LOCALES={{ implode(',', config('app.enabled_locales')) }}</code></li>
    </ul>
</div>
@endsection
