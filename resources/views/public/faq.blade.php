@extends('layouts.app', ['title' => 'الأسئلة الشائعة'])
@section('content')
<h1>الأسئلة الشائعة</h1>
@forelse($groups as $group => $faqs)
    <h2>{{ $group }}</h2>
    @foreach($faqs as $faq)
        <details class="box" style="margin-bottom:8px"><summary>{{ $faq->question }}</summary><p>{!! nl2br(e($faq->answer)) !!}</p></details>
    @endforeach
@empty <p>لا توجد أسئلة بعد.</p> @endforelse
<p>لم تجد إجابتك؟ <a href="{{ route('contact') }}">تواصل معنا</a></p>
@endsection
