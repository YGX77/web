{{-- expects $course (levels.modules.lessons loaded), $completed (array), optional $currentLesson, $passedQuizzes --}}
@php($kindIcons = ['video' => 'play', 'live' => 'live', 'text' => 'file', 'pdf' => 'file'])
<div class="path path-compact curriculum">
    @foreach($course->levels as $level)
        @if($course->levels->count() > 1)<div class="path-level">{{ $level->title }}</div>@endif
        @foreach($level->modules as $module)
            @php($hasCurrent = isset($currentLesson) && $module->lessons->contains('id', $currentLesson->id))
            @php($doneInModule = $module->lessons->whereIn('id', $completed)->count())
            <details class="path-module" @if($hasCurrent || (! isset($currentLesson) && $loop->parent->first && $loop->first)) open @endif>
                <summary><span>{{ $module->title }}</span><span class="row" style="gap:8px"><span class="count">{{ $doneInModule }}/{{ $module->lessons->count() }}</span>@include('partials.icon', ['name' => 'chevron', 'class' => 'chev'])</span></summary>
                <ol>
                    @foreach($module->lessons as $l)
                        @php($isDone = in_array($l->id, $completed))
                        <li @class(['is-done' => $isDone, 'current' => isset($currentLesson) && $currentLesson->id === $l->id])>
                            <span class="node">@if($isDone)@include('partials.icon', ['name' => 'check'])@endif</span>
                            <a href="{{ route('learn.lesson', [$course, $l]) }}" @if(isset($currentLesson) && $currentLesson->id === $l->id) aria-current="page" @endif>{{ $l->title }}</a>
                            <span class="li-meta">
                                @if($l->type === 'live' && $l->live_starts_at){{ $l->live_starts_at->format('m/d H:i') }}@endif
                                <span class="kind" title="{{ $l->typeLabel() }}">@include('partials.icon', ['name' => $kindIcons[$l->type] ?? 'file'])</span>
                            </span>
                        </li>
                    @endforeach
                    @foreach(feature('quizzes') ? ($module->quizzes ?? []) : [] as $quiz)
                        @php($passed = in_array($quiz->id, $passedQuizzes ?? []))
                        <li @class(['is-done' => $passed])>
                            <span class="node">@if($passed)@include('partials.icon', ['name' => 'check'])@endif</span>
                            <a href="{{ route('quizzes.show', [$course, $quiz]) }}">{{ $quiz->title }}</a>
                            <span class="li-meta"><span class="kind" title="{{ __('اختبار') }}">@include('partials.icon', ['name' => 'pen'])</span></span>
                        </li>
                    @endforeach
                </ol>
            </details>
        @endforeach
    @endforeach
</div>
