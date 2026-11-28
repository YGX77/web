<?php

namespace App\Admin\Resources;

use App\Admin\Field;
use App\Admin\Resource;
use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;

/** Learners (role = student). */
class UserResource extends Resource
{
    public static string $model = User::class;

    public static string $label = 'المتدربون';

    public static string $singular = 'متدرب';

    public static string $permission = 'students.manage';

    public static array $with = ['role'];

    public static array $searchable = ['name', 'email', 'phone'];

    protected static bool $staff = false;

    public static function fields(?Model $record): array
    {
        $fields = [
            Field::text('name', 'الاسم الكامل')->rules('required|max:255'),
            Field::email('email', 'البريد الإلكتروني')->rules('required|email|max:255|unique:users,email,'.($record?->id ?? 'NULL')),
            Field::text('phone', 'الهاتف / واتساب')->placeholder('+9665xxxxxxxx')->rules('nullable|max:30'),
            Field::password('password', 'كلمة المرور')->rules($record ? 'nullable|min:8' : 'required|min:8')->help($record ? 'اتركها فارغة لعدم التغيير' : ''),
            Field::select('status', 'حالة الحساب')->options(['active' => 'نشط', 'suspended' => 'موقوف'])->rules('required')->default('active'),
        ];
        if (static::$staff) {
            $fields[] = Field::select('role_id', 'الدور')->options(fn () => Role::where('name', '!=', 'student')->pluck('label', 'id')->all())->rules('required|exists:roles,id');
            $fields[] = Field::text('headline', 'المسمى / التخصص')->rules('nullable|max:255');
            $fields[] = Field::image('avatar', 'الصورة')->directory('avatars')->rules('nullable|image|max:2048');
            $fields[] = Field::textarea('bio', 'نبذة')->rules('nullable');
        }

        return $fields;
    }

    public static function columns(): array
    {
        return static::$staff
            ? ['name' => 'الاسم', 'email' => 'البريد', 'role.label' => 'الدور', 'status' => 'الحالة', 'last_login_at' => 'آخر دخول']
            : ['name' => 'الاسم', 'email' => 'البريد', 'phone' => 'الهاتف', 'enrollments_count' => 'الدورات', 'status' => 'الحالة', 'created_at' => 'تاريخ التسجيل'];
    }

    public static function filters(): array
    {
        $filters = ['status' => ['label' => 'الحالة', 'options' => ['active' => 'نشط', 'suspended' => 'موقوف']]];
        if (static::$staff) {
            $filters['role_id'] = ['label' => 'الدور', 'options' => Role::where('name', '!=', 'student')->pluck('label', 'id')->all()];
        }

        return $filters;
    }

    public static function scope(Builder $query, Request $request): Builder
    {
        $student = Role::where('name', 'student')->value('id');

        return static::$staff
            ? $query->where('role_id', '!=', $student)
            : $query->where(fn ($q) => $q->where('role_id', $student)->orWhereNull('role_id'))->withCount('enrollments');
    }

    public static function saving(Model $record, array $data, Request $request): array
    {
        if (blank($data['password'] ?? null)) {
            unset($data['password']);
        }
        if (! static::$staff) {
            $data['role_id'] = Role::where('name', 'student')->value('id');
        } elseif (! $request->user()->isAdmin() && Role::find($data['role_id'] ?? null)?->name === 'admin') {
            abort(403, 'فقط مدير النظام يمكنه منح دور المدير.');
        }

        return $data;
    }

    public static function actions(Model $record): array
    {
        $actions = [];
        if (! static::$staff) {
            $actions['التسجيلات'] = route('admin.resources.index', ['enrollments', 'user_id' => $record->id]);
            $actions['الطلبات'] = route('admin.orders.index', ['user_id' => $record->id]);
        }

        return $actions;
    }
}
