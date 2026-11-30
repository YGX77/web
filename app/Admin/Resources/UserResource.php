<?php

namespace App\Admin\Resources;

use App\Admin\Field;
use App\Admin\Resource;
use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;

/** Learners (role = student). */
class UserResource extends Resource
{
    public static string $model = User::class;

    public static string $label = 'المتدربون';

    public static string $singular = 'متدرب';

    public static string $permission = 'students.manage';

    public static array $with = ['role'];

    public static array $searchable = ['name', 'email', 'phone'];

    /** students | staff | admins */
    protected static string $mode = 'students';

    public static function fields(?Model $record): array
    {
        $fields = [
            Field::text('name', 'الاسم الكامل')->rules('required|max:255'),
            Field::email('email', 'البريد الإلكتروني (للدخول)')->rules('required|email|max:255|unique:users,email,'.($record?->id ?? 'NULL')),
            Field::text('phone', 'الهاتف / واتساب')->placeholder('+9665xxxxxxxx')->rules('nullable|max:30'),
            Field::password('password', 'كلمة المرور')->rules($record ? ['nullable', Password::min(8)] : ['required', Password::min(8)])->help($record ? 'اتركها فارغة لعدم التغيير' : '8 أحرف على الأقل'),
            Field::select('status', 'حالة الحساب')->options(['active' => 'نشط', 'suspended' => 'موقوف'])->rules('required')->default('active'),
        ];
        if (static::$mode === 'staff') {
            $fields[] = Field::select('role_id', 'الدور')->options(fn () => Role::whereNotIn('name', ['student', 'admin'])->pluck('label', 'id')->all())->rules('required|exists:roles,id');
        }
        if (static::$mode !== 'students') {
            $fields[] = Field::text('headline', 'المسمى / التخصص')->rules('nullable|max:255');
            $fields[] = Field::image('avatar', 'الصورة')->directory('avatars')->rules('nullable|image|max:2048');
            $fields[] = Field::textarea('bio', 'نبذة')->rules('nullable');
        }

        return $fields;
    }

    public static function columns(): array
    {
        return match (static::$mode) {
            'admins' => ['name' => 'الاسم', 'email' => 'البريد', 'two_factor' => 'التحقق بخطوتين', 'status' => 'الحالة', 'last_login_at' => 'آخر دخول'],
            'staff' => ['name' => 'الاسم', 'email' => 'البريد', 'role.label' => 'الدور', 'two_factor' => 'التحقق بخطوتين', 'status' => 'الحالة', 'last_login_at' => 'آخر دخول'],
            default => ['name' => 'الاسم', 'email' => 'البريد', 'phone' => 'الهاتف', 'enrollments_count' => 'الدورات', 'status' => 'الحالة', 'created_at' => 'تاريخ التسجيل'],
        };
    }

    public static function display(Model $record, string $column): mixed
    {
        if ($column === 'two_factor') {
            return $record->hasTwoFactorEnabled() ? '✔ مفعّل' : '—';
        }

        return parent::display($record, $column);
    }

    public static function filters(): array
    {
        $filters = ['status' => ['label' => 'الحالة', 'options' => ['active' => 'نشط', 'suspended' => 'موقوف']]];
        if (static::$mode === 'staff') {
            $filters['role_id'] = ['label' => 'الدور', 'options' => Role::whereNotIn('name', ['student', 'admin'])->pluck('label', 'id')->all()];
        }

        return $filters;
    }

    public static function scope(Builder $query, Request $request): Builder
    {
        $student = Role::where('name', 'student')->value('id');
        $admin = Role::where('name', 'admin')->value('id');

        return match (static::$mode) {
            'admins' => $query->where('role_id', $admin),
            'staff' => $query->whereNotNull('role_id')->whereNotIn('role_id', array_filter([$student, $admin])),
            default => $query->where(fn ($q) => $q->where('role_id', $student)->orWhereNull('role_id'))->withCount('enrollments'),
        };
    }

    public static function saving(Model $record, array $data, Request $request): array
    {
        if (blank($data['password'] ?? null)) {
            unset($data['password']);
        }
        $data['role_id'] = match (static::$mode) {
            'admins' => Role::where('name', 'admin')->value('id'),
            'students' => Role::where('name', 'student')->value('id'),
            default => $data['role_id'],
        };
        if (static::$mode === 'staff' && Role::find($data['role_id'])?->name === 'admin') {
            abort(403, 'أضف المديرين من شاشة «المديرون».');
        }
        if (static::$mode === 'admins' && $record->exists && ($data['status'] ?? 'active') !== 'active') {
            if ($record->id === $request->user()->id) {
                throw ValidationException::withMessages(['status' => 'لا يمكنك إيقاف حسابك.']);
            }
            if (static::activeAdminsExcept($record->id) === 0) {
                throw ValidationException::withMessages(['status' => 'يجب أن يبقى مدير نشط واحد على الأقل.']);
            }
        }

        return $data;
    }

    public static function activeAdminsExcept(int $userId): int
    {
        return User::where('id', '!=', $userId)->where('status', 'active')
            ->whereHas('role', fn ($q) => $q->where('name', 'admin'))->count();
    }

    public static function actions(Model $record): array
    {
        $actions = [];
        if (static::$mode === 'students') {
            $actions['التسجيلات'] = route('admin.resources.index', ['enrollments', 'user_id' => $record->id]);
            $actions['الطلبات'] = route('admin.orders.index', ['user_id' => $record->id]);
        }
        if ($record->hasTwoFactorEnabled() && auth()->user()?->can('roles.manage')) {
            $actions['إلغاء 2FA'] = 'post:'.route('admin.users.reset-two-factor', $record);
        }

        return $actions;
    }
}
