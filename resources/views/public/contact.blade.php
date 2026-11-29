@extends('layouts.app', ['title' => 'اتصل بنا'])
@section('content')
<h1>اتصل بنا</h1>
<div class="grid-2">
    <form method="post" action="{{ route('contact.send') }}" class="box stack">
        @csrf
        <div><label>الاسم</label><input type="text" name="name" value="{{ old('name', auth()->user()?->name) }}" required></div>
        <div><label>البريد الإلكتروني</label><input type="email" name="email" value="{{ old('email', auth()->user()?->email) }}" required></div>
        <div><label>الهاتف</label><input type="tel" name="phone" value="{{ old('phone') }}" dir="ltr"></div>
        <div><label>الموضوع</label><input type="text" name="subject" value="{{ old('subject') }}"></div>
        <div><label>الرسالة</label><textarea name="message" required>{{ old('message') }}</textarea></div>
        <input type="text" name="website" style="display:none" tabindex="-1" autocomplete="off">
        <button class="btn">إرسال</button>
    </form>
    <div class="box stack">
        <h2>وسائل التواصل</h2>
        @if(setting('contact_email'))<div>البريد: <a href="mailto:{{ setting('contact_email') }}">{{ setting('contact_email') }}</a></div>@endif
        @if(setting('contact_phone'))<div>الهاتف: <span dir="ltr">{{ setting('contact_phone') }}</span></div>@endif
        @if(setting('contact_whatsapp'))<div>واتساب: <a href="https://wa.me/{{ setting('contact_whatsapp') }}" target="_blank" rel="noopener">محادثة مباشرة</a></div>@endif
        @if(setting('contact_address'))<div>العنوان: {{ setting('contact_address') }}</div>@endif
        <div class="row">
            @foreach(['facebook' => 'فيسبوك', 'youtube' => 'يوتيوب', 'instagram' => 'إنستغرام', 'x' => 'X', 'telegram' => 'تيليغرام'] as $k => $label)
                @if(setting('social_'.$k))<a href="{{ setting('social_'.$k) }}" target="_blank" rel="noopener">{{ $label }}</a>@endif
            @endforeach
        </div>
        @auth @feature('support_tickets')<p>للمتدربين: يمكنك فتح <a href="{{ route('student.support.create') }}">تذكرة دعم فني أو إداري</a>.</p>@endfeature @endauth
    </div>
</div>
@endsection
