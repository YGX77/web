{{-- Success messages float as a toast; errors and notices stay inline where the user is working. --}}
@if(session('success'))
    <div class="toast-stack" role="status" aria-live="polite">
        <div class="alert success" data-autodismiss>
            @include('partials.icon', ['name' => 'check-circle'])
            <span>{{ session('success') }}</span>
            <button type="button" class="alert-close" aria-label="إغلاق" data-dismiss>&times;</button>
        </div>
    </div>
@endif
@if(session('error'))
    <div class="alert error" role="alert">@include('partials.icon', ['name' => 'alert'])<span>{{ session('error') }}</span></div>
@endif
@if($errors->any())
    <div class="alert error" role="alert">
        @include('partials.icon', ['name' => 'alert'])
        <div>
            <b>{{ __('يرجى مراجعة الحقول التالية:') }}</b>
            <ul>@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
        </div>
    </div>
@endif
