<form class="filters">
    <input type="search" name="q" value="{{ request('q') }}" placeholder="بحث...">
    <select name="category"><option value="">كل التصنيفات</option>@foreach($categories as $c)<option value="{{ $c->slug }}" @selected(request('category') === $c->slug)>{{ $c->name }}</option>@endforeach</select>
    <button class="btn">بحث</button>
</form>
