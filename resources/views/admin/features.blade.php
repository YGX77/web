@extends('layouts.admin', ['title' => 'الميزات — تشغيل وإيقاف'])
@section('content')
<div class="alert info">@include('partials.icon', ['name' => 'info'])<div>
    أوقف أي ميزة لتختفي من الموقع وحسابات المتدربين ولوحة الإدارة وتتوقف وظائفها (روابطها تعطي «الصفحة غير موجودة»). البيانات المسجلة لا تُحذف، وتعود فور إعادة التشغيل.
    @if($offCount) <b>الميزات المتوقفة حالياً: {{ $offCount }}</b> @endif
</div></div>
<form method="post" action="{{ route('admin.features.update') }}">
    @csrf @method('put')
    <div class="row" style="margin-bottom:16px">
        <button class="btn btn-navy">حفظ التغييرات</button>
        <button type="button" class="btn btn-ghost btn-sm" data-check-all="1">تشغيل الكل</button>
        <div class="search-field" style="max-width:280px;flex:1">@include('partials.icon', ['name' => 'search'])<input type="search" placeholder="ابحث عن ميزة..." aria-label="ابحث عن ميزة" data-feature-search></div>
    </div>
    <div class="grid-2">
        @foreach($groupLabels as $groupKey => $groupLabel)
            @continue(! isset($groups[$groupKey]))
            <div class="box feature-group">
                <h3>{{ $groupLabel }}</h3>
                @foreach($groups[$groupKey] as $f)
                    <label class="feature-switch" data-feature-row="{{ $f['label'] }} {{ $f['key'] }}">
                        <input type="checkbox" name="features[]" value="{{ $f['key'] }}" @checked($f['on'])>
                        <span class="switch" aria-hidden="true"></span>
                        <span>
                            <b>{{ $f['label'] }}</b>
                            @if(! empty($f['help']))<small class="muted">{{ $f['help'] }}</small>@endif
                            @if($f['requires_label'])<small class="muted">يتطلب: {{ $f['requires_label'] }}</small>@endif
                            @if($f['on'] && ! $f['effective'])<small class="warn-text">متوقفة لأن الميزة الأساسية متوقفة</small>@endif
                        </span>
                    </label>
                @endforeach
            </div>
        @endforeach
    </div>
    <div class="form-actions"><button class="btn btn-navy">حفظ التغييرات</button></div>
</form>
@push('scripts')
<script>
document.querySelector('[data-check-all]')?.addEventListener('click', () => document.querySelectorAll('input[name="features[]"]').forEach(i => i.checked = true));
document.querySelector('[data-feature-search]')?.addEventListener('input', e => {
    const q = e.target.value.trim();
    document.querySelectorAll('[data-feature-row]').forEach(r => r.style.display = !q || r.dataset.featureRow.includes(q) ? '' : 'none');
});
</script>
@endpush
@endsection
