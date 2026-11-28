<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Course;
use App\Models\Lesson;
use App\Models\LessonAttachment;
use App\Models\Level;
use App\Models\Module;
use App\Models\Question;
use App\Models\Quiz;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

/** Course builder: levels → modules (units) → lessons + quizzes. */
class CurriculumController extends Controller
{
    private function authorizeCourse(Request $request, Course $course): void
    {
        abort_unless($course->isManagedBy($request->user()), 403);
    }

    public function show(Request $request, Course $course)
    {
        $this->authorizeCourse($request, $course);
        $course->load(['levels.modules.lessons.attachments', 'levels.modules.quizzes', 'quizzes.questions']);
        $orphanModules = $course->modules()->whereNull('level_id')->with('lessons', 'quizzes')->get();

        return view('admin.curriculum.show', compact('course', 'orphanModules'));
    }

    public function storeLevel(Request $request, Course $course)
    {
        $this->authorizeCourse($request, $course);
        $data = $request->validate(['title' => 'required|max:255', 'description' => 'nullable']);
        $course->levels()->create($data + ['position' => $course->levels()->max('position') + 1]);

        return back()->with('success', 'تمت إضافة المستوى.');
    }

    public function updateLevel(Request $request, Level $level)
    {
        $this->authorizeCourse($request, $level->course);
        $level->update($request->validate(['title' => 'required|max:255', 'description' => 'nullable', 'position' => 'nullable|integer']));

        return back()->with('success', 'تم التحديث.');
    }

    public function destroyLevel(Request $request, Level $level)
    {
        $this->authorizeCourse($request, $level->course);
        $level->delete();

        return back()->with('success', 'تم حذف المستوى وكل محتواه.');
    }

    public function storeModule(Request $request, Course $course)
    {
        $this->authorizeCourse($request, $course);
        $data = $request->validate([
            'title' => 'required|max:255',
            'description' => 'nullable',
            'level_id' => ['nullable', Rule::exists('levels', 'id')->where('course_id', $course->id)],
        ]);
        $course->modules()->create($data + ['position' => $course->modules()->max('position') + 1]);

        return back()->with('success', 'تمت إضافة الوحدة.');
    }

    public function updateModule(Request $request, Module $module)
    {
        $this->authorizeCourse($request, $module->course);
        $module->update($request->validate([
            'title' => 'required|max:255', 'description' => 'nullable', 'position' => 'nullable|integer',
            'level_id' => ['nullable', Rule::exists('levels', 'id')->where('course_id', $module->course_id)],
        ]));

        return back()->with('success', 'تم التحديث.');
    }

    public function destroyModule(Request $request, Module $module)
    {
        $this->authorizeCourse($request, $module->course);
        $module->delete();

        return back()->with('success', 'تم حذف الوحدة.');
    }

    private function lessonRules(): array
    {
        return [
            'title' => 'required|max:255',
            'type' => 'required|in:'.implode(',', array_keys(Lesson::TYPES)),
            'video_url' => 'nullable|url|max:1000',
            'duration_minutes' => 'nullable|numeric|min:0',
            'content' => 'nullable',
            'live_starts_at' => 'nullable|required_if:type,live|date',
            'live_duration_minutes' => 'nullable|integer|min:1',
            'meeting_url' => 'nullable|url|max:1000',
            'recording_url' => 'nullable|url|max:1000',
            'is_preview' => 'nullable|boolean',
            'drip_days' => 'nullable|integer|min:1',
            'position' => 'nullable|integer',
            'module_id' => 'nullable|integer',
        ];
    }

    private function lessonData(Request $request): array
    {
        $data = $request->validate($this->lessonRules());
        $data['duration_seconds'] = isset($data['duration_minutes']) ? (int) round($data['duration_minutes'] * 60) : null;
        unset($data['duration_minutes']);
        $data['is_preview'] = $request->boolean('is_preview');

        return $data;
    }

    public function createLesson(Request $request, Module $module)
    {
        $this->authorizeCourse($request, $module->course);
        $lesson = new Lesson(['module_id' => $module->id, 'type' => 'video']);

        return view('admin.curriculum.lesson', ['lesson' => $lesson, 'module' => $module, 'course' => $module->course]);
    }

    public function storeLesson(Request $request, Module $module)
    {
        $this->authorizeCourse($request, $module->course);
        $data = $this->lessonData($request);
        unset($data['module_id']);
        $lesson = $module->lessons()->create($data + [
            'course_id' => $module->course_id,
            'position' => $data['position'] ?? ($module->lessons()->max('position') + 1),
        ]);

        return redirect()->route('admin.lessons.edit', $lesson)->with('success', 'تمت إضافة الدرس. يمكنك الآن إرفاق الملفات.');
    }

    public function editLesson(Request $request, Lesson $lesson)
    {
        $this->authorizeCourse($request, $lesson->course);
        $lesson->load('attachments');

        return view('admin.curriculum.lesson', ['lesson' => $lesson, 'module' => $lesson->module, 'course' => $lesson->course]);
    }

    public function updateLesson(Request $request, Lesson $lesson)
    {
        $this->authorizeCourse($request, $lesson->course);
        $data = $this->lessonData($request);
        if (! empty($data['module_id']) && ! Module::where('course_id', $lesson->course_id)->whereKey($data['module_id'])->exists()) {
            unset($data['module_id']);
        }
        $data = array_filter($data, fn ($v, $k) => $k !== 'module_id' || $v, ARRAY_FILTER_USE_BOTH);
        $lesson->update($data);

        return back()->with('success', 'تم حفظ الدرس.');
    }

    public function destroyLesson(Request $request, Lesson $lesson)
    {
        $this->authorizeCourse($request, $lesson->course);
        foreach ($lesson->attachments as $attachment) {
            Storage::disk('local')->delete($attachment->path);
        }
        $course = $lesson->course;
        $lesson->delete();

        return redirect()->route('admin.curriculum', $course)->with('success', 'تم حذف الدرس.');
    }

    public function storeAttachment(Request $request, Lesson $lesson)
    {
        $this->authorizeCourse($request, $lesson->course);
        $request->validate(['file' => 'required|file|max:204800', 'title' => 'nullable|max:255', 'downloadable' => 'nullable|boolean']);
        $file = $request->file('file');
        $lesson->attachments()->create([
            'title' => $request->input('title') ?: $file->getClientOriginalName(),
            'path' => $file->store('lessons/'.$lesson->id, 'local'), // private disk: served only to enrolled learners
            'mime' => $file->getMimeType(),
            'size' => $file->getSize(),
            'downloadable' => $request->boolean('downloadable', true),
        ]);

        return back()->with('success', 'تم رفع الملف.');
    }

    public function destroyAttachment(Request $request, LessonAttachment $attachment)
    {
        $this->authorizeCourse($request, $attachment->lesson->course);
        Storage::disk('local')->delete($attachment->path);
        $attachment->delete();

        return back()->with('success', 'تم حذف الملف.');
    }

    private function quizRules(Course $course): array
    {
        return [
            'title' => 'required|max:255',
            'description' => 'nullable',
            'module_id' => ['nullable', Rule::exists('modules', 'id')->where('course_id', $course->id)],
            'pass_score' => 'required|integer|min:0|max:100',
            'max_attempts' => 'nullable|integer|min:1',
            'time_limit_minutes' => 'nullable|integer|min:1',
            'is_final' => 'nullable|boolean',
            'is_required' => 'nullable|boolean',
        ];
    }

    public function storeQuiz(Request $request, Course $course)
    {
        $this->authorizeCourse($request, $course);
        $data = $request->validate($this->quizRules($course));
        $data['is_final'] = $request->boolean('is_final');
        $data['is_required'] = $request->boolean('is_required', true);
        $quiz = $course->quizzes()->create($data + ['position' => $course->quizzes()->max('position') + 1]);

        return redirect()->route('admin.quizzes.edit', $quiz)->with('success', 'تم إنشاء الاختبار. أضف الأسئلة الآن.');
    }

    public function editQuiz(Request $request, Quiz $quiz)
    {
        $this->authorizeCourse($request, $quiz->course);
        $quiz->load('questions');

        return view('admin.curriculum.quiz', ['quiz' => $quiz, 'course' => $quiz->course]);
    }

    public function updateQuiz(Request $request, Quiz $quiz)
    {
        $this->authorizeCourse($request, $quiz->course);
        $data = $request->validate($this->quizRules($quiz->course));
        $data['is_final'] = $request->boolean('is_final');
        $data['is_required'] = $request->boolean('is_required');
        $quiz->update($data);

        return back()->with('success', 'تم حفظ الاختبار.');
    }

    public function destroyQuiz(Request $request, Quiz $quiz)
    {
        $this->authorizeCourse($request, $quiz->course);
        $course = $quiz->course;
        $quiz->delete();

        return redirect()->route('admin.curriculum', $course)->with('success', 'تم حذف الاختبار.');
    }

    private function questionData(Request $request): array
    {
        $data = $request->validate([
            'body' => 'required',
            'type' => 'required|in:single,multiple,true_false',
            'options' => 'required_unless:type,true_false|array',
            'options.*' => 'nullable|string|max:500',
            'correct' => 'required|array|min:1',
            'correct.*' => 'integer|min:0',
            'points' => 'nullable|integer|min:1',
            'explanation' => 'nullable',
        ]);
        if ($data['type'] === 'true_false') {
            $data['options'] = ['صح', 'خطأ'];
        }
        // Drop empty options while keeping indexes of correct answers aligned.
        $options = [];
        $map = [];
        foreach ($data['options'] as $i => $text) {
            if (filled($text)) {
                $map[$i] = count($options);
                $options[] = $text;
            }
        }
        $correct = array_values(array_unique(array_filter(array_map(fn ($i) => $map[$i] ?? null, $data['correct']), fn ($v) => $v !== null)));
        if (! $correct || count($options) < 2) {
            throw \Illuminate\Validation\ValidationException::withMessages(['options' => 'يجب إدخال خيارين على الأقل وتحديد إجابة صحيحة.']);
        }
        if ($data['type'] !== 'multiple') {
            $correct = [$correct[0]];
        }
        $data['options'] = $options;
        $data['correct'] = $correct;
        $data['points'] = $data['points'] ?? 1;

        return $data;
    }

    public function storeQuestion(Request $request, Quiz $quiz)
    {
        $this->authorizeCourse($request, $quiz->course);
        $quiz->questions()->create($this->questionData($request) + ['position' => $quiz->questions()->max('position') + 1]);

        return back()->with('success', 'تمت إضافة السؤال.');
    }

    public function updateQuestion(Request $request, Question $question)
    {
        $this->authorizeCourse($request, $question->quiz->course);
        $question->update($this->questionData($request));

        return back()->with('success', 'تم تحديث السؤال.');
    }

    public function destroyQuestion(Request $request, Question $question)
    {
        $this->authorizeCourse($request, $question->quiz->course);
        $question->delete();

        return back()->with('success', 'تم حذف السؤال.');
    }

    /** Accepts positions[lessons][id]=n, positions[modules][id]=n, positions[levels][id]=n */
    public function reorder(Request $request, Course $course)
    {
        $this->authorizeCourse($request, $course);
        $map = ['levels' => Level::class, 'modules' => Module::class, 'lessons' => Lesson::class];
        foreach ($map as $key => $model) {
            foreach ((array) $request->input("positions.$key", []) as $id => $position) {
                $model::where('course_id', $course->id)->whereKey($id)->update(['position' => (int) $position]);
            }
        }

        return back()->with('success', 'تم حفظ الترتيب.');
    }

    public function learners(Request $request, Course $course)
    {
        $this->authorizeCourse($request, $course);
        $enrollments = $course->enrollments()->with('user')
            ->when($request->q, fn ($q, $term) => $q->whereHas('user', fn ($u) => $u->where('name', 'like', "%$term%")->orWhere('email', 'like', "%$term%")))
            ->latest()->paginate(50)->withQueryString();
        $quizzes = $course->quizzes;
        $attempts = \App\Models\QuizAttempt::whereIn('quiz_id', $quizzes->pluck('id'))->whereIn('user_id', $enrollments->pluck('user_id'))
            ->selectRaw('user_id, quiz_id, MAX(percent) as best, MAX(passed) as passed')->groupBy('user_id', 'quiz_id')->get()
            ->groupBy('user_id');

        return view('admin.curriculum.learners', compact('course', 'enrollments', 'quizzes', 'attempts'));
    }
}
