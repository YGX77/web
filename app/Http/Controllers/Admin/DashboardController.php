<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Course;
use App\Models\Enrollment;
use App\Models\Lesson;
use App\Models\Order;
use App\Models\Payment;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();
        $stats = [];

        if ($user->can('reports.view') || $user->can('orders.manage')) {
            $stats['مبيعات هذا الشهر'] = money(Payment::where('status', 'paid')->where('paid_at', '>=', now()->startOfMonth())->sum('amount'));
            $stats['إجمالي المبيعات'] = money(Payment::where('status', 'paid')->sum('amount'));
            $stats['تحويلات بانتظار المراجعة'] = Payment::where('status', 'pending_review')->count();
            if (feature('installments')) {
                $stats['أقساط متأخرة'] = Payment::where('status', 'due')->where('due_date', '<', today())
                    ->whereHas('order', fn ($q) => $q->where('status', 'partially_paid'))->count();
            }
        }
        if ($user->can('students.manage') || $user->can('enrollments.manage')) {
            $stats['المتدربون'] = User::whereHas('role', fn ($q) => $q->where('name', 'student'))->count();
            $stats['تسجيلات نشطة'] = Enrollment::active()->count();
            $stats['تسجيلات هذا الشهر'] = Enrollment::where('created_at', '>=', now()->startOfMonth())->count();
        }
        if ($user->can('support.manage') && feature('support_tickets')) {
            $stats['تذاكر مفتوحة'] = Ticket::where('status', 'open')->count();
        }

        $courses = Course::query()->withCount(['enrollments', 'lessons'])
            ->when(! $user->can('courses.manage_all'), fn ($q) => $q->where('instructor_id', $user->id)
                ->orWhereHas('staff', fn ($s) => $s->whereKey($user->id)))
            ->latest()->take(8)->get();

        $upcomingLive = Lesson::with('course')->where('type', 'live')->where('live_starts_at', '>=', now()->subHours(2))
            ->whereIn('course_id', $courses->pluck('id'))->orderBy('live_starts_at')->take(6)->get();

        $recentOrders = $user->can('orders.manage') ? Order::with('user')->latest()->take(8)->get() : collect();
        $pendingTransfers = $user->can('orders.manage') ? Payment::with('order.user')->where('status', 'pending_review')->latest()->take(8)->get() : collect();

        // Last six calendar months, oldest first, for the two charts.
        $months = collect(range(5, 0))->map(fn ($i) => now()->startOfMonth()->subMonths($i));
        $since = $months->first();
        $monthKey = fn ($date) => $date?->format('Y-m');
        $series = fn ($rows, $value) => $months->map(fn ($m) => [
            'label' => $m->translatedFormat('M'),
            'value' => (float) ($rows[$m->format('Y-m')] ?? 0),
        ])->all();

        $revenueChart = null;
        if ($user->can('reports.view') || $user->can('orders.manage')) {
            $paid = Payment::where('status', 'paid')->where('paid_at', '>=', $since)->get(['amount', 'paid_at'])
                ->groupBy(fn ($p) => $monthKey($p->paid_at))->map->sum('amount');
            $revenueChart = $series($paid, 'amount');
        }

        $enrollmentChart = null;
        $recentEnrollments = collect();
        if ($user->can('students.manage') || $user->can('enrollments.manage')) {
            $joined = Enrollment::where('created_at', '>=', $since)->get(['created_at'])
                ->groupBy(fn ($e) => $monthKey($e->created_at))->map->count();
            $enrollmentChart = $series($joined, 'count');
            $recentEnrollments = Enrollment::with(['user', 'course'])->latest()->take(6)->get();
        }

        $publishedCourses = Course::published()->count();

        return view('admin.dashboard', compact('stats', 'courses', 'upcomingLive', 'recentOrders', 'pendingTransfers',
            'revenueChart', 'enrollmentChart', 'recentEnrollments', 'publishedCourses'));
    }
}
