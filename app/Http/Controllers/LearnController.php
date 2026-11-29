<?php

namespace App\Http\Controllers;

use App\Models\Course;
use App\Models\Lesson;
use App\Models\LessonAttachment;
use App\Models\LessonNote;
use App\Models\LessonProgress;
use App\Services\AccessService;
use App\Services\CertificateService;
use App\Services\CheckoutService;
use App\Services\ProgressService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

/** Learning hall: course curriculum, lesson player, progress, favorites, notes, downloads. */
class LearnController extends Controller
{
    public function __construct(private AccessService $access, private ProgressService $progress) {}

    /** Free courses and subscription holders can enroll in one click. */
    public function enroll(Request $request, Course $course, CheckoutService $checkout)
    {
        $user = $request->user();
        abort_unless($course->status === 'published', 404);
        if ($this->access->canAccessCourse($user, $course)) {
            return redirect()->route('learn.course', $course);
        }
        if (feature('subscriptions') && $this->access->enrollThroughSubscription($user, $course)) {
            return redirect()->route('learn.course', $course)->with('success', 'تم فتح الدورة ضمن اشتراكك.');
        }
        if ($course->isFree()) {
            if (! feature('free_enrollment')) {
                return back()->with('error', 'التسجيل في الدورات المجانية متوقف حالياً.');
            }
            $checkout->createOrder($user, $course, null, 1, 'free');

            return redirect()->route('learn.course', $course)->with('success', 'تم تسجيلك في الدورة.');
        }

        if (! feature('paid_enrollment')) {
            return back()->with('error', 'التسجيل في هذه الدورة مغلق حالياً.');
        }

        return redirect()->route('checkout.show', ['course', $course->id]);
    }

    private function ensureAccess(Request $request, Course $course): void
    {
        $user = $request->user();
        if (! $this->access->canAccessCourse($user, $course) && ! (feature('subscriptions') && $this->access->enrollThroughSubscription($user, $course))) {
            abort(redirect()->route('courses.show', $course)->with('error', 'يجب التسجيل في الدورة للوصول إلى محتواها، أو أن صلاحية وصولك قد انتهت.'));
        }
    }

    public function course(Request $request, Course $course, CertificateService $certificates)
    {
        $this->ensureAccess($request, $course);
        $user = $request->user();
        $course->load(['levels.modules.lessons', 'levels.modules.quizzes', 'quizzes']);
        $enrollment = $this->access->activeEnrollment($user, $course);

        return view('learn.course', [
            'course' => $course,
            'enrollment' => $enrollment,
            'completed' => $this->progress->completedLessonIds($user, $course),
            'passedQuizzes' => $course->quizzes->filter(fn ($q) => $q->passedBy($user))->pluck('id')->all(),
            'certificate' => $user->certificates()->where('course_id', $course->id)->whereNull('revoked_at')->first(),
            'missing' => $certificates->missingRequirements($user, $course),
            'nextLesson' => $enrollment?->lastLesson ?? $course->orderedLessons()->first(),
            'upcomingLive' => $course->lessons()->where('type', 'live')->where('live_starts_at', '>=', now()->subHours(3))->orderBy('live_starts_at')->get(),
        ]);
    }

    public function lesson(Request $request, Course $course, Lesson $lesson)
    {
        abort_unless($lesson->course_id === $course->id, 404);
        $user = $request->user();
        if (! ($lesson->is_preview && feature('lesson_preview'))) {
            $this->ensureAccess($request, $course);
        }
        if ($unlock = $this->access->dripAvailableAt($user, $lesson)) {
            return redirect()->route('learn.course', $course)->with('error', 'سيتاح هذا الدرس بتاريخ '.$unlock->format('Y-m-d'));
        }

        $lesson->load('attachments', 'module');
        $ordered = $course->orderedLessons();
        $index = $ordered->search(fn ($l) => $l->id === $lesson->id);
        $hasAccess = $this->access->canAccessCourse($user, $course);
        if ($hasAccess) {
            $this->progress->touchEnrollment($user, $lesson);
        }

        return view('learn.lesson', [
            'course' => $course->load('levels.modules.lessons'),
            'lesson' => $lesson,
            'hasAccess' => $hasAccess,
            'previous' => $index > 0 ? $ordered[$index - 1] : null,
            'next' => $index !== false && $index < $ordered->count() - 1 ? $ordered[$index + 1] : null,
            'progress' => LessonProgress::where('user_id', $user->id)->where('lesson_id', $lesson->id)->first(),
            'completed' => $this->progress->completedLessonIds($user, $course),
            'isFavorite' => $user->favorites()->whereKey($lesson->id)->exists(),
            'notes' => LessonNote::where('user_id', $user->id)->where('lesson_id', $lesson->id)->latest()->get(),
        ]);
    }

    private function authorizeLesson(Request $request, Lesson $lesson): void
    {
        abort_unless($this->access->canViewLesson($request->user(), $lesson) && $this->access->canAccessCourse($request->user(), $lesson->course), 403);
    }

    /** Saves the resume position (called periodically by the player). */
    public function progress(Request $request, Lesson $lesson)
    {
        $this->authorizeLesson($request, $lesson);
        $data = $request->validate(['position' => 'required|integer|min:0']);
        $this->progress->savePosition($request->user(), $lesson, $data['position']);

        return response()->json(['ok' => true]);
    }

    public function complete(Request $request, Lesson $lesson)
    {
        $this->authorizeLesson($request, $lesson);
        $enrollment = $this->progress->complete($request->user(), $lesson, ! $request->boolean('undo'));

        if ($request->expectsJson()) {
            return response()->json(['progress' => $enrollment?->progress]);
        }
        $next = $request->input('next') ? Lesson::where('course_id', $lesson->course_id)->find($request->input('next')) : null;

        return $next
            ? redirect()->route('learn.lesson', [$lesson->course, $next])
            : back()->with('success', 'تم تحديث تقدمك.');
    }

    public function favorite(Request $request, Lesson $lesson)
    {
        $this->authorizeLesson($request, $lesson);
        $request->user()->favorites()->toggle($lesson->id);

        return back();
    }

    public function note(Request $request, Lesson $lesson)
    {
        $this->authorizeLesson($request, $lesson);
        if ($request->filled('delete')) {
            LessonNote::where('user_id', $request->user()->id)->whereKey($request->delete)->delete();

            return back();
        }
        $data = $request->validate(['body' => 'required|max:5000']);
        LessonNote::create($data + ['user_id' => $request->user()->id, 'lesson_id' => $lesson->id]);

        return back()->with('success', 'تم حفظ الملاحظة.');
    }

    public function download(Request $request, LessonAttachment $attachment)
    {
        $lesson = $attachment->lesson;
        abort_unless($this->access->canViewLesson($request->user(), $lesson), 403);
        abort_unless(Storage::disk('local')->exists($attachment->path), 404);

        $name = $attachment->title.'.'.pathinfo($attachment->path, PATHINFO_EXTENSION);

        return $attachment->downloadable
            ? Storage::disk('local')->download($attachment->path, $name)
            : Storage::disk('local')->response($attachment->path, $name, ['Content-Disposition' => 'inline']); // view only
    }
}
