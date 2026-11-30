@extends('layouts.admin', ['title' => ($record->exists ? 'تعديل ' : 'إضافة ').$resource::$singular])
@section('actions')
    @if($record->exists) @foreach($resource::actions($record) as $label => $url) @unless(str_starts_with($url, 'post:'))<a class="btn btn-outline btn-sm" href="{{ $url }}">{{ $label }}</a>@endunless @endforeach @endif
    <a class="btn btn-ghost btn-sm" href="{{ route('admin.resources.index', $slug) }}">@include('partials.icon', ['name' => 'arrow', 'class' => 'icon-back']) {{ $resource::$label }}</a>
@endsection
@section('content')
<form method="post" enctype="multipart/form-data" class="box"
      action="{{ $record->exists ? route('admin.resources.update', [$slug, $record->getKey()]) : route('admin.resources.store', $slug) }}">
    @csrf
    @if($record->exists) @method('put') @endif
    <div class="form-grid">
        @foreach($resource::fields($record->exists ? $record : null) as $field)
            @php($name = $field->name)
            @php($value = old($name, $record->exists ? $record->{$name} : $field->default))
            @if($field->type === 'heading')
                <h3 class="form-heading">{{ $field->label }}</h3>
                @continue
            @endif
            <div @class(['full' => $field->fullWidth, 'has-error' => $errors->has($name)])>
                @if($field->type !== 'checkbox')<label for="f-{{ $name }}">{{ $field->label }}</label>@endif
                @switch($field->type)
                    @case('textarea')
                        <textarea id="f-{{ $name }}" name="{{ $name }}" placeholder="{{ $field->placeholder }}">{{ $value }}</textarea>
                        @break
                    @case('editor')
                        <textarea id="f-{{ $name }}" name="{{ $name }}" class="editor" placeholder="يدعم HTML">{{ $value }}</textarea>
                        @break
                    @case('select')
                        <select id="f-{{ $name }}" name="{{ $name }}">
                            <option value="">—</option>
                            @foreach($field->resolvedOptions() as $k => $label)<option value="{{ $k }}" @selected((string) $value === (string) $k)>{{ $label }}</option>@endforeach
                        </select>
                        @break
                    @case('checkbox')
                        <label class="checkbox"><input type="checkbox" name="{{ $name }}" value="1" @checked($value)> {{ $field->label }}</label>
                        @break
                    @case('many')
                        @php($selected = old($name, $record->exists ? $record->{$field->relation ?? $name}->pluck('id')->all() : []))
                        <div class="checklist">@foreach($field->resolvedOptions() as $k => $label)<label class="checkbox"><input type="checkbox" name="{{ $name }}[]" value="{{ $k }}" @checked(in_array($k, $selected))> {{ $label }}</label>@endforeach</div>
                        @break
                    @case('checklist')
                        @php($selected = (array) ($value ?? []))
                        <div class="checklist">@foreach($field->resolvedOptions() as $k => $label)<label class="checkbox"><input type="checkbox" name="{{ $name }}[]" value="{{ $k }}" @checked(in_array($k, $selected))> {{ $label }}</label>@endforeach</div>
                        @break
                    @case('image')
                    @case('file')
                        @if($record->{$name})
                            <div class="small">
                                @if($field->type === 'image')<img src="{{ asset('storage/'.$record->{$name}) }}" style="max-height:90px">@else الملف الحالي: {{ basename($record->{$name}) }} @endif
                                <label class="checkbox"><input type="checkbox" name="{{ $name }}_remove" value="1"> إزالة</label>
                            </div>
                        @endif
                        <input id="f-{{ $name }}" type="file" name="{{ $name }}" @if($field->type === 'image') accept="image/*" @endif>
                        @break
                    @case('date')
                        <input id="f-{{ $name }}" type="date" name="{{ $name }}" value="{{ $value instanceof \Carbon\CarbonInterface ? $value->format('Y-m-d') : $value }}">
                        @break
                    @case('datetime')
                        <input id="f-{{ $name }}" type="datetime-local" name="{{ $name }}" value="{{ $value instanceof \Carbon\CarbonInterface ? $value->format('Y-m-d\TH:i') : $value }}">
                        @break
                    @case('password')
                        <input id="f-{{ $name }}" type="password" name="{{ $name }}" autocomplete="new-password">
                        @break
                    @case('number')
                        <input id="f-{{ $name }}" type="number" step="any" name="{{ $name }}" value="{{ $value }}">
                        @break
                    @default
                        <input id="f-{{ $name }}" type="{{ in_array($field->type, ['email', 'url']) ? $field->type : 'text' }}" name="{{ $name }}" value="{{ $value }}" placeholder="{{ $field->placeholder }}">
                @endswitch
                @if($field->help)<div class="field-help">{{ $field->help }}</div>@endif
                @error($name)<div class="field-error">{{ $message }}</div>@enderror
            </div>
        @endforeach
    </div>
    <div class="form-actions">
        <button class="btn btn-navy">{{ $record->exists ? 'حفظ التعديلات' : 'إضافة '.$resource::$singular }}</button>
        <a class="btn btn-ghost" href="{{ route('admin.resources.index', $slug) }}">إلغاء</a>
    </div>
</form>
@if($record->exists && $record instanceof \App\Models\User && auth()->user()->can('roles.manage') && ! $record->isAdmin() && feature('impersonation'))
    <form method="post" action="{{ route('admin.users.impersonate', $record) }}" class="box" style="margin-top:24px"><p class="muted small" style="margin-top:0">للدعم الفني: تصفّح المنصة كما يراها هذا المستخدم.</p>@csrf<button class="btn btn-outline" data-confirm="الدخول بحساب هذا المستخدم؟">الدخول بحساب المستخدم (للدعم)</button></form>
@endif
@endsection
