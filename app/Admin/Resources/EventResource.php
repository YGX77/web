<?php

namespace App\Admin\Resources;

use App\Admin\Field;
use App\Admin\Resource;
use App\Models\Course;
use App\Models\Event;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;

class EventResource extends Resource
{
    public static string $model = Event::class;

    public static string $label = 'الفعاليات والمحاضرات';

    public static string $singular = 'فعالية';

    public static string $permission = 'events.manage';

    public static array $searchable = ['title'];

    public static string $sort = 'starts_at';

    public static function fields(?Model $record): array
    {
        return [
            Field::select('type', 'النوع')->options(Event::TYPES)->rules('required'),
            Field::text('title', 'العنوان')->rules('required|max:255'),
            Field::text('slug', 'الرابط المختصر')->rules('nullable|max:120|unique:events,slug,'.($record?->id ?? 'NULL')),
            Field::text('summary', 'ملخص')->rules('nullable|max:500')->wide(),
            Field::editor('description', 'التفاصيل')->rules('nullable'),
            Field::image('thumbnail', 'الصورة')->directory('events')->rules('nullable|image|max:4096'),
            Field::datetime('starts_at', 'يبدأ في')->rules('required|date'),
            Field::datetime('ends_at', 'ينتهي في')->rules('nullable|date|after_or_equal:starts_at'),
            Field::text('location', 'المكان')->placeholder('عن بعد / عنوان القاعة')->rules('nullable|max:255'),
            Field::url('meeting_url', 'رابط الحضور (يظهر للمسجلين فقط)')->rules('nullable|url'),
            Field::url('recording_url', 'رابط التسجيل')->rules('nullable|url'),
            Field::select('course_id', 'خاصة بمتدربي دورة')->options(fn () => Course::pluck('title', 'id')->all())->rules('nullable|exists:courses,id'),
            Field::number('capacity', 'عدد المقاعد')->rules('nullable|integer|min:1'),
            Field::checkbox('registration_open', 'التسجيل مفتوح')->default(true),
            Field::select('status', 'الحالة')->options(['draft' => 'مسودة', 'published' => 'منشورة'])->rules('required')->default('published'),
        ];
    }

    public static function columns(): array
    {
        return ['title' => 'العنوان', 'type' => 'النوع', 'starts_at' => 'الموعد', 'registrations_count' => 'المسجلون', 'status' => 'الحالة'];
    }

    public static function scope(Builder $query, Request $request): Builder
    {
        return $query->withCount('registrations');
    }

    public static function actions(Model $record): array
    {
        return ['المسجلون' => route('admin.resources.index', ['event-registrations', 'event_id' => $record->id])];
    }
}
