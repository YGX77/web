<?php

namespace App\Admin\Resources;

use App\Admin\Field;
use App\Admin\Resource;
use App\Models\Course;
use App\Models\Package;
use Illuminate\Database\Eloquent\Model;

class PackageResource extends Resource
{
    public static string $model = Package::class;

    public static string $label = 'الباقات والاشتراكات';

    public static string $singular = 'باقة / اشتراك';

    public static string $permission = 'packages.manage';

    public static array $searchable = ['title'];

    public static function fields(?Model $record): array
    {
        return [
            Field::select('type', 'النوع')->options(Package::TYPES)->rules('required|in:bundle,subscription')->default('bundle')
                ->help('الباقة: مجموعة دورات تُشترى مرة واحدة. الاشتراك: وصول لمدة محددة.'),
            Field::text('title', 'العنوان')->rules('required|max:255'),
            Field::text('slug', 'الرابط المختصر')->rules('nullable|max:120|unique:packages,slug,'.($record?->id ?? 'NULL')),
            Field::textarea('description', 'الوصف')->rules('nullable'),
            Field::image('thumbnail', 'الصورة')->directory('packages')->rules('nullable|image|max:4096'),
            Field::number('price', 'السعر')->rules('required|numeric|min:0')->default(0),
            Field::number('sale_price', 'سعر العرض')->rules('nullable|numeric|min:0'),
            Field::text('currency', 'العملة')->rules('required|size:3')->default(config('lms.currency')),
            Field::number('duration_days', 'مدة الوصول بالأيام')->rules('nullable|required_if:type,subscription|integer|min:1')->help('إلزامي للاشتراكات. فارغ للباقات = حسب إعداد كل دورة'),
            Field::checkbox('includes_all_courses', 'يشمل جميع الدورات (اشتراك شامل)'),
            Field::many('courses', 'الدورات المشمولة')->relation('courses')->options(fn () => Course::orderBy('title')->pluck('title', 'id')->all()),
            Field::checkbox('allow_installments', 'السماح بالتقسيط'),
            Field::number('max_installments', 'أقصى عدد للدفعات')->rules('nullable|integer|min:1|max:24')->default(1),
            Field::select('status', 'الحالة')->options(['draft' => 'مسودة', 'published' => 'منشورة'])->rules('required')->default('draft'),
            Field::checkbox('is_featured', 'مميزة'),
        ];
    }

    public static function columns(): array
    {
        return ['title' => 'العنوان', 'type' => 'النوع', 'price' => 'السعر', 'duration_days' => 'المدة (يوم)', 'status' => 'الحالة'];
    }

    public static function filters(): array
    {
        return ['type' => ['label' => 'النوع', 'options' => Package::TYPES]];
    }
}
