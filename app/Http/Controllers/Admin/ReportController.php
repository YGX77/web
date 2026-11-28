<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Course;
use App\Models\Enrollment;
use App\Models\Payment;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class ReportController extends Controller
{
    private function range(Request $request): array
    {
        $from = $request->date('from') ?? now()->subMonths(11)->startOfMonth();
        $to = ($request->date('to') ?? now())->copy()->endOfDay();

        return [Carbon::parse($from)->startOfDay(), $to];
    }

    private function monthExpr(string $column): string
    {
        return DB::connection()->getDriverName() === 'sqlite'
            ? "strftime('%Y-%m', {$column})"
            : "DATE_FORMAT({$column}, '%Y-%m')";
    }

    public function data(Request $request): array
    {
        [$from, $to] = $this->range($request);

        $salesByMonth = Payment::where('status', 'paid')->whereBetween('paid_at', [$from, $to])
            ->selectRaw($this->monthExpr('paid_at').' as month, SUM(amount) as total, COUNT(*) as count')
            ->groupBy('month')->orderBy('month')->get();

        $enrollmentsByMonth = Enrollment::whereBetween('created_at', [$from, $to])
            ->selectRaw($this->monthExpr('created_at').' as month, COUNT(*) as count')
            ->groupBy('month')->orderBy('month')->get();

        $byMethod = Payment::where('status', 'paid')->whereBetween('paid_at', [$from, $to])
            ->selectRaw('method, SUM(amount) as total, COUNT(*) as count')->groupBy('method')->get();

        $courses = Course::withCount([
            'enrollments',
            'enrollments as active_count' => fn ($q) => $q->where('status', 'active'),
            'enrollments as completed_count' => fn ($q) => $q->whereNotNull('completed_at'),
        ])->withAvg('enrollments as avg_progress', 'progress')->get()
            ->map(function (Course $course) use ($from, $to) {
                $course->revenue = (float) DB::table('payments')
                    ->join('order_items', 'order_items.order_id', '=', 'payments.order_id')
                    ->where('order_items.purchasable_type', 'course')->where('order_items.purchasable_id', $course->id)
                    ->where('payments.status', 'paid')->whereBetween('payments.paid_at', [$from, $to])
                    ->sum('payments.amount');

                return $course;
            })->sortByDesc('revenue')->values();

        $outstanding = Payment::where('status', 'due')->whereHas('order', fn ($q) => $q->where('status', 'partially_paid'))->sum('amount');

        return compact('from', 'to', 'salesByMonth', 'enrollmentsByMonth', 'byMethod', 'courses', 'outstanding');
    }

    public function index(Request $request)
    {
        return view('admin.reports', $this->data($request));
    }

    public function export(Request $request, string $report)
    {
        $data = $this->data($request);
        [$header, $rows] = match ($report) {
            'sales' => [['الشهر', 'عدد الدفعات', 'الإجمالي'], $data['salesByMonth']->map(fn ($r) => [$r->month, $r->count, $r->total])],
            'enrollments' => [['الشهر', 'عدد التسجيلات'], $data['enrollmentsByMonth']->map(fn ($r) => [$r->month, $r->count])],
            'courses' => [['الدورة', 'النوع', 'التسجيلات', 'النشطة', 'المكتملة', 'متوسط التقدم %', 'الإيرادات'],
                $data['courses']->map(fn ($c) => [$c->title, $c->typeLabel(), $c->enrollments_count, $c->active_count, $c->completed_count, round((float) $c->avg_progress), $c->revenue])],
            default => abort(404),
        };

        return response()->streamDownload(function () use ($header, $rows) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, $header);
            foreach ($rows as $row) {
                fputcsv($out, $row);
            }
            fclose($out);
        }, "report-{$report}-".now()->format('Ymd').'.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }
}
