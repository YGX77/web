<?php

namespace App\Admin\Resources;

use App\Admin\Field;
use App\Admin\Resource;
use App\Models\Role;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;

class RoleResource extends Resource
{
    public static string $model = Role::class;

    public static string $label = 'الأدوار والصلاحيات';

    public static string $singular = 'دور';

    public static string $permission = 'roles.manage';

    public static string $sort = 'id';

    public static string $direction = 'asc';

    public static function fields(?Model $record): array
    {
        return [
            Field::text('label', 'اسم الدور')->rules('required|max:255'),
            Field::text('name', 'المعرّف (بالإنجليزية)')->rules('required|alpha_dash|max:50|unique:roles,name,'.($record?->id ?? 'NULL')),
            Field::checklist('permissions', 'الصلاحيات')->options(['*' => 'جميع الصلاحيات (مدير النظام)'] + config('lms.permissions')),
        ];
    }

    public static function columns(): array
    {
        return ['label' => 'الدور', 'name' => 'المعرّف', 'users_count' => 'عدد المستخدمين'];
    }

    public static function scope($query, Request $request): \Illuminate\Database\Eloquent\Builder
    {
        return $query->withCount('users');
    }

    public static function saving(Model $record, array $data, Request $request): array
    {
        if ($record->is_system) {
            $data['name'] = $record->name; // system role identifiers are fixed
        }
        if ($record->name === 'admin') {
            $data['permissions'] = ['*'];
        }

        return $data;
    }

    public static function display(Model $record, string $column): mixed
    {
        return parent::display($record, $column);
    }
}
