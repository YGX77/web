<div class="auth-side on-navy">
    @include('partials.logo-mark', ['id' => 'auth', 'class' => 'auth-mark'])
    <h2 style="margin-top:28px">{{ __('حسابك في المعهد الدولي جاد') }}</h2>
    <p>{{ __('حساب واحد لدوراتك وتقدمك وشهاداتك ومدفوعاتك.') }}</p>
    <ul>
        <li>@include('partials.icon', ['name' => 'play']) {{ __('تابع الدروس من حيث توقفت') }}</li>
        @feature('certificates')<li>@include('partials.icon', ['name' => 'award']) {{ __('احصل على شهادة إتمام قابلة للتحقق') }}</li>@endfeature
        @feature('live_sessions')<li>@include('partials.icon', ['name' => 'calendar']) {{ __('مواعيد المحاضرات المباشرة وتسجيلاتها') }}</li>@endfeature
        <li>@include('partials.icon', ['name' => 'receipt']) {{ __('طلباتك وإيصالاتك وأقساطك في مكان واحد') }}</li>
    </ul>
</div>
