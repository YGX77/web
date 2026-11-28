<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\Event;
use App\Models\Lesson;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();
        $enrollments = $user->enrollments()->with(['course', 'lastLesson'])->latest('last_accessed_at')->get();
        $activeIds = $enrollments->filter->isActive()->pluck('course_id');

        return view('student.dashboard', [
            'enrollments' => $enrollments,
            'upcoming' => $this->upcomingSessions($user, $activeIds)->take(5),
            'notifications' => $user->unreadNotifications()->take(5)->get(),
            'dueInstallments' => $user->payments()->with('order')->where('status', 'due')
                ->whereHas('order', fn ($q) => $q->where('status', 'partially_paid'))->orderBy('due_date')->get(),
            'certificatesCount' => $user->certificates()->whereNull('revoked_at')->count(),
            'subscriptions' => $user->subscriptions()->active()->with('package')->get(),
        ]);
    }

    public function courses(Request $request)
    {
        return view('student.courses', [
            'enrollments' => $request->user()->enrollments()->with(['course.instructor', 'lastLesson'])->latest()->get(),
        ]);
    }

    public function favorites(Request $request)
    {
        return view('student.favorites', [
            'lessons' => $request->user()->favorites()->with('course')->latest('lesson_favorites.created_at')->get(),
        ]);
    }

    private function upcomingSessions($user, $courseIds)
    {
        $lessons = Lesson::with('course')->where('type', 'live')->whereIn('course_id', $courseIds)
            ->where('live_starts_at', '>=', now()->subHours(3))->orderBy('live_starts_at')->get()
            ->map(fn ($l) => ['title' => $l->title, 'course' => $l->course->title, 'at' => $l->live_starts_at,
                'url' => route('learn.lesson', [$l->course, $l]), 'kind' => 'محاضرة مباشرة', 'live' => $l->isLiveNow()]);

        $events = Event::where('status', 'published')->where('starts_at', '>=', now()->subHours(3))
            ->whereHas('registrations', fn ($q) => $q->where('status', '!=', 'cancelled')
                ->where(fn ($w) => $w->where('user_id', $user->id)->orWhere('email', $user->email)))
            ->orderBy('starts_at')->get()
            ->map(fn ($e) => ['title' => $e->title, 'course' => $e->typeLabel(), 'at' => $e->starts_at,
                'url' => route('events.show', $e), 'kind' => $e->typeLabel(), 'live' => false]);

        return $lessons->concat($events)->sortBy('at')->values();
    }

    public function schedule(Request $request)
    {
        $user = $request->user();
        $courseIds = $user->enrollments()->active()->pluck('course_id');

        return view('student.schedule', [
            'sessions' => $this->upcomingSessions($user, $courseIds),
            'recordings' => Lesson::with('course')->where('type', 'live')->whereIn('course_id', $courseIds)
                ->whereNotNull('recording_url')->latest('live_starts_at')->get(),
        ]);
    }

    public function certificates(Request $request)
    {
        $user = $request->user();

        return view('student.certificates', [
            'certificates' => $user->certificates()->with('course')->latest('issued_at')->get(),
            'inProgress' => $user->enrollments()->with('course')->whereNull('completed_at')->get()
                ->filter(fn ($e) => $e->course?->certificate_enabled),
        ]);
    }

    public function notifications(Request $request)
    {
        return view('student.notifications', ['notifications' => $request->user()->notifications()->paginate(30)]);
    }

    public function markNotificationsRead(Request $request)
    {
        $request->user()->unreadNotifications->markAsRead();

        return back();
    }
}
