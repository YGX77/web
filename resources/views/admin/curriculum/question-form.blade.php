<form method="post" action="{{ $action }}" class="stack">
    @csrf @if($method === 'put') @method('put') @endif
    <div><label>نص السؤال</label><textarea name="body" required style="min-height:70px">{{ $question->body }}</textarea></div>
    <div class="row">
        <label>النوع <select name="type">@foreach(\App\Models\Question::TYPES as $k => $v)<option value="{{ $k }}" @selected($question->type === $k)>{{ $v }}</option>@endforeach</select></label>
        <label>الدرجة <input type="number" name="points" value="{{ $question->points ?? 1 }}" min="1" style="width:80px"></label>
    </div>
    <div class="field-help">اكتب الخيارات وحدد الإجابة/الإجابات الصحيحة. لأسئلة صح/خطأ: الخيار الأول = صح، الثاني = خطأ.</div>
    @for($o = 0; $o < max(5, count($question->options ?? [])); $o++)
        <div class="row">
            <input type="checkbox" name="correct[]" value="{{ $o }}" @checked(in_array($o, $question->correct ?? [])) title="إجابة صحيحة">
            <input type="text" name="options[{{ $o }}]" value="{{ $question->options[$o] ?? '' }}" placeholder="الخيار {{ $o + 1 }}" style="flex:1">
        </div>
    @endfor
    <div><label>شرح الإجابة (يظهر بعد النجاح)</label><input type="text" name="explanation" value="{{ $question->explanation }}"></div>
    <div><button class="btn btn-sm">حفظ السؤال</button></div>
</form>
