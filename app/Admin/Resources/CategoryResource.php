<?php

namespace App\Admin\Resources;

use App\Admin\Field;
use App\Admin\Resource;
use App\Models\Category;
use Illuminate\Database\Eloquent\Model;

class CategoryResource extends Resource
{
    public static string $model = Category::class;

    public static string $label = 'التصنيفات';

    public static string $singular = 'تصنيف';

    public static string $permission = 'courses.manage_all';

    public static array $searchable = ['name'];

    public static string $sort = 'position';

    public static string $direction = 'asc';

    public static function fields(?Model $record): array
    {
        return [
            Field::text('name', 'الاسم')->rules('required|max:255'),
            Field::text('slug', 'الرابط المختصر')->rules('nullable|max:120|unique:categories,slug,'.($record?->id ?? 'NULL')),
            Field::number('position', 'الترتيب')->rules('nullable|integer')->default(0),
            Field::textarea('description', 'الوصف')->rules('nullable'),
        ];
    }

    public static function columns(): array
    {
        return ['name' => 'الاسم', 'slug' => 'الرابط', 'position' => 'الترتيب'];
    }
}
