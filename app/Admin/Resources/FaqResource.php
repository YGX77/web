<?php

namespace App\Admin\Resources;

use App\Admin\Field;
use App\Admin\Resource;
use App\Models\Faq;
use Illuminate\Database\Eloquent\Model;

class FaqResource extends Resource
{
    public static string $model = Faq::class;

    public static string $label = 'الأسئلة الشائعة';

    public static string $singular = 'سؤال';

    public static string $permission = 'content.manage';

    public static array $searchable = ['question'];

    public static string $sort = 'position';

    public static string $direction = 'asc';

    public static function fields(?Model $record): array
    {
        return [
            Field::text('group', 'المجموعة')->rules('required|max:100')->default('عام')->placeholder('التسجيل / الدفع / التعلم / الشهادات'),
            Field::text('question', 'السؤال')->rules('required|max:255')->wide(),
            Field::textarea('answer', 'الإجابة')->rules('required'),
            Field::number('position', 'الترتيب')->rules('nullable|integer')->default(0),
            Field::checkbox('is_active', 'ظاهر')->default(true),
        ];
    }

    public static function columns(): array
    {
        return ['question' => 'السؤال', 'group' => 'المجموعة', 'position' => 'الترتيب', 'is_active' => 'ظاهر'];
    }
}
