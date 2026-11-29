<?php

namespace App\Services;

use App\Models\Course;
use App\Models\Enrollment;
use App\Models\Lesson;
use App\Models\Subscription;
use App\Models\User;

/**
 * Single source of truth for "may this user see this content?".
 */
class AccessService
{
    public function activeEnrollment(?User $user, Course $course): ?Enrollment
    {
        if (! $user) {
            return null;
        }

        return Enrollment::query()->active()->where('user_id', $user->id)->where('course_id', $course->id)->first();
    }

    public function coveringSubscription(?User $user, Course $course): ?Subscription
    {
        if (! $user || ! feature('subscriptions')) {
            return null;
        }

        return Subscription::query()->active()->where('user_id', $user->id)->with('package')->get()
            ->first(fn (Subscription $s) => $s->package && $s->package->covers($course));
    }

    public function canAccessCourse(?User $user, Course $course): bool
    {
        if (! $user || $user->status !== 'active') {
            return false;
        }
        if ($course->isManagedBy($user)) {
            return true;
        }

        return $this->activeEnrollment($user, $course) !== null;
    }

    /**
     * Subscription holders get an enrollment record (so progress can be tracked) the
     * first time they open a course that their subscription covers.
     */
    public function enrollThroughSubscription(User $user, Course $course): ?Enrollment
    {
        $subscription = $this->coveringSubscription($user, $course);
        if (! $subscription) {
            return null;
        }

        return Enrollment::updateOrCreate(
            ['user_id' => $user->id, 'course_id' => $course->id],
            ['source' => 'subscription', 'status' => 'active', 'starts_at' => now(), 'expires_at' => $subscription->ends_at]
        );
    }

    public function canViewLesson(?User $user, Lesson $lesson): bool
    {
        if ($lesson->is_preview && feature('lesson_preview')) {
            return true;
        }
        $course = $lesson->course;
        if (! $this->canAccessCourse($user, $course)) {
            return false;
        }

        return $this->dripAvailableAt($user, $lesson) === null;
    }

    /** Returns the date a drip-scheduled lesson unlocks, or null when available now. */
    public function dripAvailableAt(?User $user, Lesson $lesson): ?\Illuminate\Support\Carbon
    {
        if (! feature('drip') || ! $lesson->drip_days || ! $user || $lesson->course->isManagedBy($user)) {
            return null;
        }
        $enrollment = $this->activeEnrollment($user, $lesson->course);
        $start = $enrollment?->starts_at ?? $enrollment?->created_at;
        if (! $start) {
            return null;
        }
        $unlock = $start->copy()->addDays($lesson->drip_days);

        return $unlock->isFuture() ? $unlock : null;
    }
}
