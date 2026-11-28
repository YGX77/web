<?php

namespace App\Admin\Resources;

use App\Admin\Field;
use App\Admin\Resource;
use App\Models\Course;
use App\Models\Testimonial;
use Illuminate\Database\Eloquent\Model;

class TestimonialResource extends Resource
{
    public static string $model = Testimonial::class;

    public static string $label = 'آراء المتدربين';

    public static string $singular = 'رأي';

    public static string $permission = 'content.manage';

    public static array $with = ['course'];

    public static array $searchable = ['name', 'body'];

    public static function fields(?Model $record): array
    {
        return [
            Field::text('name', 'الاسم')->rules('required|max:255'),
            Field::text('title', 'الصفة / البلد')->rules('nullable|max:255'),
            Field::select('course_id', 'الدورة')->options(fn () => Course::pluck('title', 'id')->all())->rules('nullable|exists:courses,id'),
            Field::select('rating', 'التقييم')->options([5 => '5', 4 => '4', 3 => '3', 2 => '2', 1 => '1'])->rules('required|integer|between:1,5')->default(5),
            Field::textarea('body', 'نص الرأي')->rules('required'),
            Field::url('video_url', 'رابط فيديو')->rules('nullable|url'),
            Field::checkbox('is_approved', 'معتمد للنشر'),
            Field::checkbox('is_featured', 'يظهر في الرئيسية'),
        ];
    }

    public static function columns(): array
    {
        return ['name' => 'الاسم', 'course.title' => 'الدورة', 'rating' => 'التقييم', 'is_approved' => 'معتمد', 'is_featured' => 'مميز', 'created_at' => 'التاريخ'];
    }

    public static function filters(): array
    {
        return ['is_approved' => ['label' => 'الاعتماد', 'options' => ['1' => 'معتمد', '0' => 'بانتظار المراجعة']]];
    }
}
