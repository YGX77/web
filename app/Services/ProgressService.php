<?php

namespace App\Services;

use App\Models\Course;
use App\Models\Enrollment;
use App\Models\Lesson;
use App\Models\LessonProgress;
use App\Models\User;

class ProgressService
{
    public function __construct(private CertificateService $certificates) {}

    public function savePosition(User $user, Lesson $lesson, int $seconds): LessonProgress
    {
        $progress = LessonProgress::firstOrNew(['user_id' => $user->id, 'lesson_id' => $lesson->id]);
        $progress->position_seconds = max(0, $seconds);
        $progress->save();

        $this->touchEnrollment($user, $lesson);

        return $progress;
    }

    public function complete(User $user, Lesson $lesson, bool $completed = true): Enrollment|null
    {
        $progress = LessonProgress::firstOrNew(['user_id' => $user->id, 'lesson_id' => $lesson->id]);
        $progress->completed_at = $completed ? ($progress->completed_at ?? now()) : null;
        $progress->save();

        return $this->recalculate($user, $lesson->course, $lesson);
    }

    public function touchEnrollment(User $user, Lesson $lesson): void
    {
        Enrollment::where('user_id', $user->id)->where('course_id', $lesson->course_id)
            ->update(['last_lesson_id' => $lesson->id, 'last_accessed_at' => now()]);
    }

    public function percent(User $user, Course $course): int
    {
        $lessonIds = $course->lessons()->pluck('id');
        $quizIds = feature('quizzes') ? $course->quizzes()->where('is_required', true)->pluck('id') : collect();
        $total = $lessonIds->count() + $quizIds->count();
        if ($total === 0) {
            return 0;
        }
        $done = LessonProgress::where('user_id', $user->id)->whereIn('lesson_id', $lessonIds)->whereNotNull('completed_at')->count();
        $done += \App\Models\QuizAttempt::where('user_id', $user->id)->whereIn('quiz_id', $quizIds)->where('passed', true)
            ->distinct('quiz_id')->count('quiz_id');

        return (int) floor($done / $total * 100);
    }

    public function recalculate(User $user, Course $course, ?Lesson $lastLesson = null): ?Enrollment
    {
        $enrollment = Enrollment::where('user_id', $user->id)->where('course_id', $course->id)->first();
        if (! $enrollment) {
            return null;
        }
        $enrollment->progress = $this->percent($user, $course);
        if ($lastLesson) {
            $enrollment->last_lesson_id = $lastLesson->id;
            $enrollment->last_accessed_at = now();
        }
        if ($enrollment->progress >= 100 && ! $enrollment->completed_at) {
            $enrollment->completed_at = now();
        }
        $enrollment->save();

        $this->certificates->issueIfEligible($user, $course);

        return $enrollment;
    }

    /** IDs of completed lessons for quick lookups in views. */
    public function completedLessonIds(User $user, Course $course): array
    {
        return LessonProgress::where('user_id', $user->id)
            ->whereIn('lesson_id', $course->lessons()->pluck('id'))
            ->whereNotNull('completed_at')->pluck('lesson_id')->all();
    }
}
