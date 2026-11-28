<?php

namespace App\Admin\Resources;

use App\Admin\Field;
use App\Admin\Resource;
use App\Models\Course;
use App\Models\Enrollment;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;

class EnrollmentResource extends Resource
{
    public static string $model = Enrollment::class;

    public static string $label = 'التسجيلات';

    public static string $singular = 'تسجيل';

    public static string $permission = 'enrollments.manage';

    public static array $with = ['user', 'course'];

    public static function fields(?Model $record): array
    {
        return [
            Field::select('user_id', 'المتدرب')->options(fn () => User::orderBy('name')->get()->mapWithKeys(fn ($u) => [$u->id => "{$u->name} — {$u->email}"])->all())->rules('required|exists:users,id'),
            Field::select('course_id', 'الدورة')->options(fn () => Course::orderBy('title')->pluck('title', 'id')->all())
                ->rules(['required', 'exists:courses,id', \Illuminate\Validation\Rule::unique('enrollments')->where('user_id', request('user_id'))->ignore($record?->id)]),
            Field::select('status', 'الحالة')->options(Enrollment::STATUSES)->rules('required')->default('active'),
            Field::select('source', 'المصدر')->options(Enrollment::SOURCES)->rules('required')->default('manual'),
            Field::datetime('starts_at', 'بداية الوصول')->rules('nullable|date'),
            Field::datetime('expires_at', 'نهاية الوصول')->rules('nullable|date')->help('فارغ = وصول دائم'),
            Field::textarea('notes', 'ملاحظات')->rules('nullable'),
        ];
    }

    public static function columns(): array
    {
        return ['user.name' => 'المتدرب', 'course.title' => 'الدورة', 'status' => 'الحالة', 'source' => 'المصدر', 'progress' => 'التقدم %', 'expires_at' => 'ينتهي في', 'created_at' => 'التاريخ'];
    }

    public static function filters(): array
    {
        return [
            'status' => ['label' => 'الحالة', 'options' => Enrollment::STATUSES],
            'source' => ['label' => 'المصدر', 'options' => Enrollment::SOURCES],
            'course_id' => ['label' => 'الدورة', 'options' => Course::pluck('title', 'id')->all()],
        ];
    }

    public static function scope(Builder $query, Request $request): Builder
    {
        if ($request->filled('user_id')) {
            $query->where('user_id', $request->integer('user_id'));
        }
        if ($request->filled('q')) {
            $term = '%'.$request->q.'%';
            $query->whereHas('user', fn ($q) => $q->where('name', 'like', $term)->orWhere('email', 'like', $term));
        }

        return $query;
    }

    public static function saving(Model $record, array $data, Request $request): array
    {
        $data['starts_at'] ??= now();
        if (! $record->exists && empty($data['expires_at'])) {
            $days = Course::find($data['course_id'])?->access_days;
            $data['expires_at'] = $days ? now()->addDays($days) : null;
        }

        return $data;
    }
}
