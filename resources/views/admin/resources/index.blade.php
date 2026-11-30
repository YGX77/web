@extends('layouts.admin', ['title' => $resource::$label])
@section('subtitle', number_format($records->total()).' '.($records->total() === 1 ? 'سجل' : 'سجلات').(request()->filled('q') ? ' تطابق «'.request('q').'»' : ''))
@section('actions')
    <a class="btn btn-outline" href="{{ route('admin.resources.export', [$slug] + request()->query()) }}">@include('partials.icon', ['name' => 'download']) تصدير CSV</a>
    @if($resource::$canCreate)<a class="btn btn-navy" href="{{ route('admin.resources.create', $slug) }}">@include('partials.icon', ['name' => 'plus']) إضافة {{ $resource::$singular }}</a>@endif
@endsection
@section('content')
@php($filtered = request()->filled('q') || collect(array_keys($resource::filters()))->contains(fn ($f) => request()->filled($f)))
<div class="data-card">
    <div class="toolbar">
        <form class="filters" role="search" data-autosubmit>
            @foreach(request()->only(['user_id', 'affiliate_id']) as $k => $v)<input type="hidden" name="{{ $k }}" value="{{ $v }}">@endforeach
            <div class="search-field">@include('partials.icon', ['name' => 'search'])<input type="search" name="q" value="{{ request('q') }}" placeholder="بحث في {{ $resource::$label }}" aria-label="بحث"></div>
            @foreach($resource::filters() as $name => $filter)
                <select name="{{ $name }}" aria-label="{{ $filter['label'] }}"><option value="">{{ $filter['label'] }}: الكل</option>@foreach($filter['options'] as $k => $v)<option value="{{ $k }}" @selected((string) request($name) === (string) $k)>{{ $v }}</option>@endforeach</select>
            @endforeach
            <button class="btn btn-outline">@include('partials.icon', ['name' => 'filter']) تصفية</button>
            @if($filtered)<a class="btn btn-ghost" href="{{ route('admin.resources.index', [$slug] + request()->only(['user_id', 'affiliate_id'])) }}">مسح</a>@endif
        </form>
    </div>
    @if($records->isEmpty())
        <div class="empty-state">
            @include('partials.icon', ['name' => $filtered ? 'search' : 'inbox'])
            <h3>{{ $filtered ? 'لا توجد نتائج مطابقة' : 'لا توجد '.$resource::$label.' بعد' }}</h3>
            <p>{{ $filtered ? 'جرّب كلمة بحث أخرى أو امسح عوامل التصفية.' : 'ستظهر السجلات هنا فور إضافتها.' }}</p>
            @if(! $filtered && $resource::$canCreate)<a class="btn btn-sm btn-navy" href="{{ route('admin.resources.create', $slug) }}">إضافة {{ $resource::$singular }}</a>@endif
        </div>
    @else
    <div class="table-wrap">
    <table>
        <thead><tr>@foreach($resource::columns() as $label)<th scope="col">{{ $label }}</th>@endforeach<th scope="col"><span class="sr-only">إجراءات</span></th></tr></thead>
        <tbody>
        @foreach($records as $record)
            <tr>
                @foreach(array_keys($resource::columns()) as $i => $column)
                    @php($value = $resource::display($record, $column))
                    <td>@if($column === 'status')<span class="status status-{{ $record->status }}">{{ $value }}</span>@elseif($i === 0 && $resource::$canEdit)<a href="{{ route('admin.resources.edit', [$slug, $record->getKey()]) }}"><b>{{ $value }}</b></a>@else{{ $value }}@endif</td>
                @endforeach
                <td class="actions">
                    @if($resource::$canEdit)<a class="row-action" href="{{ route('admin.resources.edit', [$slug, $record->getKey()]) }}">@include('partials.icon', ['name' => 'edit']) تعديل</a>@endif
                    @foreach($resource::actions($record) as $label => $url)
                        @if(str_starts_with($url, 'post:'))
                            <form method="post" action="{{ substr($url, 5) }}" class="inline">@csrf<button class="row-action" data-confirm="{{ $label }}؟">{{ $label }}</button></form>
                        @else
                            <a class="row-action" href="{{ $url }}">{{ $label }}</a>
                        @endif
                    @endforeach
                    @if($resource::$canDelete)
                        <form method="post" action="{{ route('admin.resources.destroy', [$slug, $record->getKey()]) }}" class="inline">@csrf @method('delete')<button class="row-action danger" data-confirm="حذف هذا السجل نهائياً؟ لا يمكن التراجع عن هذا الإجراء." aria-label="حذف">@include('partials.icon', ['name' => 'trash'])</button></form>
                    @endif
                </td>
            </tr>
        @endforeach
        </tbody>
    </table>
    </div>
    @if($records->hasPages()){{ $records->links() }}@endif
    @endif
</div>
@endsection
