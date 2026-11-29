<?php

namespace App\Admin\Resources;

use App\Admin\Field;
use App\Admin\Resource;
use App\Models\Category;
use App\Models\Course;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;

class CourseResource extends Resource
{
    public static string $model = Course::class;

    public static string $label = 'الدورات والبرامج';

    public static string $singular = 'دورة / برنامج';

    public static string $permission = 'courses.manage-any';

    public static array $with = ['category', 'instructor'];

    public static array $searchable = ['title', 'slug'];

    public static function fields(?Model $record): array
    {
        return [
            Field::heading('h1', 'المعلومات الأساسية'),
            Field::select('type', 'نوع البرنامج')->options(Course::TYPES)->rules('required|in:recorded,live,program')->default('recorded'),
            Field::text('title', 'العنوان')->rules('required|max:255'),
            Field::text('slug', 'الرابط المختصر (slug)')->rules('nullable|max:120|unique:courses,slug,'.($record?->id ?? 'NULL'))->help('يُنشأ تلقائياً عند تركه فارغاً'),
            Field::select('category_id', 'التصنيف')->options(fn () => Category::orderBy('position')->pluck('name', 'id')->all())->rules('nullable|exists:categories,id'),
            Field::select('instructor_id', 'المدرب الرئيسي')->options(fn () => static::staffOptions())->rules('nullable|exists:users,id'),
            Field::many('staff', 'مدربون ومشرفون إضافيون')->relation('staff')->options(fn () => static::staffOptions()),
            Field::text('summary', 'وصف مختصر')->rules('nullable|max:500')->wide(),
            Field::editor('description', 'الوصف التفصيلي')->rules('nullable'),
            Field::textarea('outcomes', 'محاور / مخرجات الدورة')->help('سطر لكل محور')->rules('nullable'),
            Field::textarea('requirements', 'المتطلبات')->help('سطر لكل متطلب')->rules('nullable'),
            Field::text('audience', 'الفئة المستهدفة')->rules('nullable|max:255'),
            Field::text('duration', 'المدة')->placeholder('مثال: 6 أسابيع / 20 ساعة')->rules('nullable|max:100'),
            Field::text('difficulty', 'المستوى')->placeholder('مبتدئ / متوسط / متقدم')->rules('nullable|max:100'),
            Field::image('thumbnail', 'الصورة')->directory('courses')->rules('nullable|image|max:4096'),
            Field::url('promo_video_url', 'فيديو تعريفي (YouTube / Vimeo)')->rules('nullable|url'),

            Field::heading('h2', 'السعر والوصول'),
            Field::number('price', 'السعر')->rules('required|numeric|min:0')->default(0),
            Field::number('sale_price', 'سعر العرض')->rules('nullable|numeric|min:0'),
            Field::text('currency', 'العملة')->rules('required|size:3')->default(config('lms.currency')),
            Field::number('access_days', 'مدة صلاحية الوصول (بالأيام)')->help('اتركه فارغاً للوصول مدى الحياة')->rules('nullable|integer|min:1'),
            Field::checkbox('allow_installments', 'السماح بالتقسيط')->help(feature('installments') ? '' : 'ميزة التقسيط متوقفة حالياً من صفحة الميزات'),
            Field::number('max_installments', 'أقصى عدد للدفعات')->rules('nullable|integer|min:1|max:24')->default(1),

            Field::heading('h3', 'المواعيد (للدورات المباشرة)'),
            Field::date('starts_on', 'تاريخ البدء')->rules('nullable|date'),
            Field::date('ends_on', 'تاريخ الانتهاء')->rules('nullable|date'),
            Field::text('schedule_note', 'ملاحظة المواعيد')->placeholder('كل سبت 8 مساءً بتوقيت مكة')->rules('nullable|max:255'),
            Field::number('capacity', 'عدد المقاعد')->rules('nullable|integer|min:1'),

            Field::heading('h4', 'الشهادة والإكمال'),
            Field::checkbox('certificate_enabled', 'إصدار شهادة عند الإكمال')->default(true),
            Field::number('completion_threshold', 'نسبة إكمال الدروس المطلوبة %')->rules('required|integer|min:0|max:100')->default(100),
            Field::checkbox('require_quizzes_passed', 'اشتراط اجتياز الاختبارات الإلزامية')->default(true),

            Field::heading('h5', 'النشر وتحسين محركات البحث'),
            Field::select('status', 'الحالة')->options(Course::STATUSES)->rules('required')->default('draft'),
            Field::checkbox('is_featured', 'دورة مميزة (تظهر في الرئيسية)'),
            Field::text('meta_title', 'عنوان SEO')->rules('nullable|max:255'),
            Field::text('meta_description', 'وصف SEO')->rules('nullable|max:300'),
        ];
    }

    public static function columns(): array
    {
        return [
            'title' => 'العنوان',
            'type' => 'النوع',
            'instructor.name' => 'المدرب',
            'price' => 'السعر',
            'enrollments_count' => 'المسجلون',
            'status' => 'الحالة',
        ];
    }

    public static function filters(): array
    {
        return [
            'type' => ['label' => 'النوع', 'options' => Course::TYPES],
            'status' => ['label' => 'الحالة', 'options' => Course::STATUSES],
            'category_id' => ['label' => 'التصنيف', 'options' => Category::pluck('name', 'id')->all()],
        ];
    }

    public static function scope(Builder $query, Request $request): Builder
    {
        $query->withCount('enrollments');
        $user = $request->user();
        if (! $user->can('courses.manage_all')) {
            $query->where(fn ($q) => $q->where('instructor_id', $user->id)
                ->orWhereHas('staff', fn ($s) => $s->whereKey($user->id)));
        }

        return $query;
    }

    public static function saving(Model $record, array $data, Request $request): array
    {
        if (($data['status'] ?? null) === 'published' && ! $record->published_at) {
            $data['published_at'] = now();
        }
        if (! $request->user()->can('courses.manage_all') && ! $record->exists) {
            $data['instructor_id'] = $request->user()->id;
        }

        return $data;
    }

    public static function saved(Model $record, Request $request): void
    {
        // Every course needs at least one level/module so lessons can be added right away.
        if ($record->levels()->doesntExist()) {
            $level = $record->levels()->create(['title' => $record->type === 'program' ? 'المستوى الأول' : 'محتوى الدورة']);
            $record->modules()->create(['level_id' => $level->id, 'title' => 'الوحدة الأولى']);
        }
    }

    public static function actions(Model $record): array
    {
        return [
            'المنهج والدروس' => route('admin.curriculum', $record),
            'المتدربون' => route('admin.courses.learners', $record),
            'عرض' => route('courses.show', $record),
        ];
    }

    public static function staffOptions(): array
    {
        return User::whereHas('role', fn ($q) => $q->where('name', '!=', 'student'))->orderBy('name')->pluck('name', 'id')->all();
    }
}
