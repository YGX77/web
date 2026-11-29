@extends('layouts.app', ['title' => 'لوحة التحكم'])
@section('student')
<h1>مرحباً {{ auth()->user()->name }}</h1>
<div class="stats">
    <div class="stat"><b>{{ $enrollments->filter->isActive()->count() }}</b>دورات نشطة</div>
    <div class="stat"><b>{{ $enrollments->whereNotNull('completed_at')->count() }}</b>دورات مكتملة</div>
    @feature('certificates')<div class="stat"><b>{{ $certificatesCount }}</b>شهادات</div>@endfeature
    @feature('notify_database')<div class="stat"><b>{{ auth()->user()->unreadNotifications()->count() }}</b>إشعارات جديدة</div>@endfeature
</div>

@foreach($dueInstallments as $payment)
    <div class="alert {{ $payment->due_date->isPast() ? 'error' : 'info' }} section">
        القسط رقم {{ $payment->installment_number }} للطلب {{ $payment->order->number }} بقيمة {{ money($payment->amount, $payment->currency) }} مستحق في {{ $payment->due_date->format('Y-m-d') }}.
        <a href="{{ route('student.orders.show', $payment->order) }}">ادفع الآن</a>
    </div>
@endforeach

@foreach($subscriptions as $sub)
    <div class="alert info">اشتراكك «{{ $sub->package->title }}» نشط @if($sub->ends_at) حتى {{ $sub->ends_at->format('Y-m-d') }} @endif. <a href="{{ route('courses.index') }}">تصفح الدورات المشمولة</a></div>
@endforeach

<div class="grid-2 section">
    <div class="box">
        <h2>تابع التعلم</h2>
        @forelse($enrollments->filter->isActive()->take(5) as $enrollment)
            <div style="margin-bottom:12px">
                <div class="row between"><a href="{{ route('learn.course', $enrollment->course) }}">{{ $enrollment->course->title }}</a><span>{{ $enrollment->progress }}%</span></div>
                <div class="progress"><span style="width: {{ $enrollment->progress }}%"></span></div>
                @if($enrollment->lastLesson)<div class="small"><a href="{{ route('learn.lesson', [$enrollment->course, $enrollment->lastLesson]) }}">استكمال: {{ $enrollment->lastLesson->title }}</a></div>@endif
            </div>
        @empty
            <p>لم تسجل في أي دورة بعد. <a href="{{ route('courses.index') }}">تصفح الدورات</a></p>
        @endforelse
    </div>
    @feature('live_sessions')
    <div class="box">
        <h2>المواعيد القادمة</h2>
        @forelse($upcoming as $s)
            <div><a href="{{ $s['url'] }}">{{ $s['title'] }}</a> @if($s['live'])<span class="badge">مباشر الآن</span>@endif<div class="small muted">{{ $s['kind'] }} · {{ $s['course'] }} · {{ $s['at']->format('Y-m-d H:i') }}</div></div>
        @empty <p class="muted">لا توجد مواعيد قادمة.</p> @endforelse
        <a href="{{ route('student.schedule') }}">كل المواعيد</a>
    </div>
    @endfeature
</div>

@feature('notify_database')
<div class="box">
    <div class="row between"><h2>آخر الإشعارات</h2><a href="{{ route('student.notifications') }}">الكل</a></div>
    @forelse($notifications as $n)
        <div><b>{{ $n->data['title'] ?? '' }}</b> — {{ $n->data['body'] ?? '' }} @if(!empty($n->data['url']))<a href="{{ $n->data['url'] }}">عرض</a>@endif <span class="small muted">{{ $n->created_at->diffForHumans() }}</span></div>
    @empty <p class="muted">لا توجد إشعارات جديدة.</p> @endforelse
</div>
@endfeature
@endsection
