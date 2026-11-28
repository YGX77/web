@extends('layouts.admin', ['title' => $resource::$label])
@section('content')
<div class="row between" style="margin-bottom:12px">
    <form class="filters" style="margin:0;flex:1">
        @foreach(request()->only(['user_id', 'affiliate_id']) as $k => $v)<input type="hidden" name="{{ $k }}" value="{{ $v }}">@endforeach
        <input type="search" name="q" value="{{ request('q') }}" placeholder="بحث...">
        @foreach($resource::filters() as $name => $filter)
            <select name="{{ $name }}"><option value="">{{ $filter['label'] }}: الكل</option>@foreach($filter['options'] as $k => $v)<option value="{{ $k }}" @selected((string) request($name) === (string) $k)>{{ $v }}</option>@endforeach</select>
        @endforeach
        <button class="btn btn-outline">تصفية</button>
    </form>
    <div class="row">
        <a class="btn btn-outline" href="{{ route('admin.resources.export', [$slug] + request()->query()) }}">تصدير CSV</a>
        @if($resource::$canCreate)<a class="btn" href="{{ route('admin.resources.create', $slug) }}">+ إضافة {{ $resource::$singular }}</a>@endif
    </div>
</div>
<div class="table-wrap">
<table>
    <tr>@foreach($resource::columns() as $label)<th>{{ $label }}</th>@endforeach<th></th></tr>
    @forelse($records as $record)
        <tr>
            @foreach(array_keys($resource::columns()) as $column)
                @php($value = $resource::display($record, $column))
                <td>@if(in_array($column, ['status']))<span class="status status-{{ $record->status }}">{{ $value }}</span>@else{{ $value }}@endif</td>
            @endforeach
            <td class="actions">
                @if($resource::$canEdit)<a href="{{ route('admin.resources.edit', [$slug, $record->getKey()]) }}">تعديل</a>@endif
                @foreach($resource::actions($record) as $label => $url)
                    @if(str_starts_with($url, 'post:'))
                        <form method="post" action="{{ substr($url, 5) }}" class="inline">@csrf<button class="link" data-confirm="{{ $label }}؟">{{ $label }}</button></form>
                    @else
                        <a href="{{ $url }}">{{ $label }}</a>
                    @endif
                @endforeach
                @if($resource::$canDelete)
                    <form method="post" action="{{ route('admin.resources.destroy', [$slug, $record->getKey()]) }}" class="inline">@csrf @method('delete')<button class="link" style="color:var(--danger)" data-confirm="هل أنت متأكد من الحذف؟">حذف</button></form>
                @endif
            </td>
        </tr>
    @empty
        <tr><td colspan="{{ count($resource::columns()) + 1 }}">لا توجد بيانات.</td></tr>
    @endforelse
</table>
</div>
{{ $records->links() }}
@endsection
