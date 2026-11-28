<?php

namespace App\Admin\Resources;

use App\Admin\Field;
use App\Admin\Resource;
use App\Models\Category;
use App\Models\Post;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;

class PostResource extends Resource
{
    public static string $model = Post::class;

    public static string $label = 'المدونة والمكتبة';

    public static string $singular = 'مقال / مادة';

    public static string $permission = 'content.manage';

    public static array $searchable = ['title'];

    public static function fields(?Model $record): array
    {
        return [
            Field::select('type', 'النوع')->options(Post::TYPES)->rules('required'),
            Field::text('title', 'العنوان')->rules('required|max:255'),
            Field::text('slug', 'الرابط المختصر')->rules('nullable|max:120|unique:posts,slug,'.($record?->id ?? 'NULL')),
            Field::select('category_id', 'التصنيف')->options(fn () => Category::pluck('name', 'id')->all())->rules('nullable|exists:categories,id'),
            Field::text('excerpt', 'مقتطف')->rules('nullable|max:500')->wide(),
            Field::editor('body', 'المحتوى')->rules('nullable'),
            Field::image('thumbnail', 'الصورة')->directory('posts')->rules('nullable|image|max:4096'),
            Field::file('file_path', 'ملف للتحميل (PDF ...)')->directory('library')->rules('nullable|file|max:51200'),
            Field::checkbox('members_only', 'للأعضاء المسجلين فقط'),
            Field::select('status', 'الحالة')->options(['draft' => 'مسودة', 'published' => 'منشور'])->rules('required')->default('draft'),
            Field::datetime('published_at', 'تاريخ النشر')->rules('nullable|date'),
            Field::text('meta_title', 'عنوان SEO')->rules('nullable|max:255'),
            Field::text('meta_description', 'وصف SEO')->rules('nullable|max:300'),
        ];
    }

    public static function columns(): array
    {
        return ['title' => 'العنوان', 'type' => 'النوع', 'status' => 'الحالة', 'views' => 'المشاهدات', 'published_at' => 'النشر'];
    }

    public static function filters(): array
    {
        return ['type' => ['label' => 'النوع', 'options' => Post::TYPES]];
    }

    public static function saving(Model $record, array $data, Request $request): array
    {
        $data['author_id'] = $record->author_id ?? $request->user()->id;
        if ($data['status'] === 'published' && empty($data['published_at'])) {
            $data['published_at'] = $record->published_at ?? now();
        }

        return $data;
    }
}
