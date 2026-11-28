<?php

namespace App\Admin\Resources;

use App\Admin\Field;
use App\Admin\Resource;
use App\Models\Certificate;
use App\Models\Course;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;

class CertificateResource extends Resource
{
    public static string $model = Certificate::class;

    public static string $label = 'الشهادات';

    public static string $singular = 'شهادة';

    public static string $permission = 'certificates.manage';

    public static array $with = ['user', 'course'];

    public static array $searchable = ['code', 'recipient_name', 'title'];

    public static function fields(?Model $record): array
    {
        return [
            Field::select('user_id', 'المتدرب')->options(fn () => User::orderBy('name')->get()->mapWithKeys(fn ($u) => [$u->id => "{$u->name} — {$u->email}"])->all())->rules('required|exists:users,id'),
            Field::select('course_id', 'الدورة / البرنامج')->options(fn () => Course::pluck('title', 'id')->all())->rules('nullable|exists:courses,id'),
            Field::text('recipient_name', 'الاسم على الشهادة')->rules('nullable|max:255')->help('فارغ = اسم المتدرب'),
            Field::text('title', 'عنوان الشهادة')->rules('nullable|max:255')->help('فارغ = اسم الدورة'),
            Field::text('grade', 'التقدير')->rules('nullable|max:100'),
            Field::number('hours', 'عدد الساعات')->rules('nullable|integer|min:1'),
            Field::datetime('issued_at', 'تاريخ الإصدار')->rules('nullable|date'),
        ];
    }

    public static function columns(): array
    {
        return ['code' => 'رمز التحقق', 'recipient_name' => 'المتدرب', 'title' => 'الشهادة', 'grade' => 'التقدير', 'issued_at' => 'الإصدار', 'revoked_at' => 'ملغاة في'];
    }

    public static function saving(Model $record, array $data, Request $request): array
    {
        $data['recipient_name'] = $data['recipient_name'] ?: User::find($data['user_id'])->name;
        $data['title'] = $data['title'] ?: (Course::find($data['course_id'])?->title ?? 'شهادة حضور');
        $data['issued_at'] = $data['issued_at'] ?? $record->issued_at ?? now();
        $data['issued_by'] ??= $request->user()->id;

        return $data;
    }

    public static function actions(Model $record): array
    {
        $actions = ['عرض' => route('certificates.show', $record->code)];
        if (! $record->revoked_at) {
            $actions['إلغاء'] = 'post:'.route('admin.certificates.revoke', $record);
        }

        return $actions;
    }
}
