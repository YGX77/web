<?php

namespace App\Admin\Resources;

use App\Admin\Resource;
use App\Models\ActivityLog;
use Illuminate\Database\Eloquent\Model;

class ActivityLogResource extends Resource
{
    public static string $model = ActivityLog::class;

    public static string $label = 'سجل النشاط';

    public static string $singular = 'نشاط';

    public static string $permission = 'roles.manage';

    public static array $with = ['user'];

    public static array $searchable = ['action'];

    public static bool $canCreate = false;

    public static bool $canEdit = false;

    public static bool $canDelete = false;

    public static function fields(?Model $record): array
    {
        return [];
    }

    public static function columns(): array
    {
        return ['created_at' => 'الوقت', 'user.name' => 'المستخدم', 'action' => 'الإجراء', 'subject_type' => 'العنصر', 'subject_id' => '#', 'ip' => 'IP'];
    }
}
