@extends('layouts.admin', ['title' => ($record->exists ? 'تعديل ' : 'إضافة ').$resource::$singular])
@section('content')
<p><a href="{{ route('admin.resources.index', $slug) }}">← {{ $resource::$label }}</a>
    @if($record->exists) @foreach($resource::actions($record) as $label => $url) @unless(str_starts_with($url, 'post:')) · <a href="{{ $url }}">{{ $label }}</a> @endunless @endforeach @endif
</p>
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
            <div @class(['full' => $field->fullWidth])>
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
            </div>
        @endforeach
    </div>
    <p><button class="btn">حفظ</button></p>
</form>
@if($record->exists && $record instanceof \App\Models\User && auth()->user()->can('roles.manage') && ! $record->isAdmin() && feature('impersonation'))
    <form method="post" action="{{ route('admin.users.impersonate', $record) }}" class="section">@csrf<button class="btn btn-outline" data-confirm="الدخول بحساب هذا المستخدم؟">الدخول بحساب المستخدم (للدعم)</button></form>
@endif
@endsection
