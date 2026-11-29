<?php

namespace App\Services;

use App\Models\Certificate;
use App\Models\Course;
use App\Models\LessonProgress;
use App\Models\QuizAttempt;
use App\Models\User;
use App\Notifications\GeneralNotification;

class CertificateService
{
    /** Checks completion rules and returns a list of unmet requirements (empty = eligible). */
    public function missingRequirements(User $user, Course $course): array
    {
        $missing = [];
        if (! $course->certificate_enabled || ! feature('certificates')) {
            return ['لا تمنح هذه الدورة شهادة.'];
        }
        $lessonIds = $course->lessons()->pluck('id');
        if ($lessonIds->isNotEmpty()) {
            $done = LessonProgress::where('user_id', $user->id)->whereIn('lesson_id', $lessonIds)->whereNotNull('completed_at')->count();
            $percent = (int) floor($done / $lessonIds->count() * 100);
            if ($percent < $course->completion_threshold) {
                $missing[] = "إكمال {$course->completion_threshold}% من الدروس (المنجز حالياً {$percent}%).";
            }
        }
        if ($course->require_quizzes_passed && feature('quizzes')) {
            foreach ($course->quizzes()->where('is_required', true)->get() as $quiz) {
                if (! $quiz->passedBy($user)) {
                    $missing[] = "اجتياز الاختبار: {$quiz->title}";
                }
            }
        }

        return $missing;
    }

    public function issueIfEligible(User $user, Course $course): ?Certificate
    {
        $existing = Certificate::where('user_id', $user->id)->where('course_id', $course->id)->first();
        if ($existing || ! feature('certificates_auto')) {
            return $existing;
        }
        if ($this->missingRequirements($user, $course)) {
            return null;
        }

        return $this->issue($user, $course);
    }

    public function issue(User $user, Course $course, ?string $grade = null, ?int $issuedBy = null): Certificate
    {
        $grade ??= $this->gradeFor($user, $course);
        $certificate = Certificate::create([
            'user_id' => $user->id,
            'course_id' => $course->id,
            'recipient_name' => $user->name,
            'title' => $course->title,
            'grade' => $grade,
            'hours' => (int) ceil(($course->lessons()->sum('duration_seconds') ?: 0) / 3600) ?: null,
            'issued_by' => $issuedBy,
        ]);

        $user->notify(new GeneralNotification(
            'تهانينا! تم إصدار شهادتك',
            "تم إصدار شهادة إتمام «{$course->title}». يمكنك عرضها وتحميلها من صفحة شهاداتي.",
            route('student.certificates'),
            ['database', 'mail', 'whatsapp'],
        ));

        return $certificate;
    }

    private function gradeFor(User $user, Course $course): ?string
    {
        $final = $course->quizzes()->where('is_final', true)->first();
        if (! $final) {
            return null;
        }
        $best = QuizAttempt::where('user_id', $user->id)->where('quiz_id', $final->id)->max('percent');
        if ($best === null) {
            return null;
        }

        return match (true) {
            $best >= 90 => 'ممتاز',
            $best >= 80 => 'جيد جداً',
            $best >= 70 => 'جيد',
            default => 'مقبول',
        };
    }
}
