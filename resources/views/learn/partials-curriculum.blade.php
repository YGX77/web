{{-- expects $course (levels.modules.lessons loaded), $completed (array), optional $currentLesson, $passedQuizzes --}}
<div class="curriculum">
    @foreach($course->levels as $level)
        @if($course->levels->count() > 1)<div class="level-title">{{ $level->title }}</div>@endif
        @foreach($level->modules as $module)
            <div class="module-title">{{ $module->title }}</div>
            <ul>
                @foreach($module->lessons as $l)
                    <li @class(['current' => isset($currentLesson) && $currentLesson->id === $l->id])>
                        <a href="{{ route('learn.lesson', [$course, $l]) }}">{{ $l->title }}</a>
                        <span>
                            @if($l->type === 'live' && $l->live_starts_at)<span class="small muted">{{ $l->live_starts_at->format('m/d H:i') }}</span>@endif
                            @if(in_array($l->id, $completed))<span class="done">✔</span>@endif
                        </span>
                    </li>
                @endforeach
                @foreach(feature('quizzes') ? ($module->quizzes ?? []) : [] as $quiz)
                    <li><a href="{{ route('quizzes.show', [$course, $quiz]) }}">📝 {{ $quiz->title }}</a>@if(in_array($quiz->id, $passedQuizzes ?? []))<span class="done">✔</span>@endif</li>
                @endforeach
            </ul>
        @endforeach
    @endforeach
</div>
