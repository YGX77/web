<?php

namespace App\Admin\Resources;

use App\Admin\Field;
use App\Admin\Resource;
use App\Models\Package;
use App\Models\Subscription;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;

class SubscriptionResource extends Resource
{
    public static string $model = Subscription::class;

    public static string $label = 'اشتراكات المتدربين';

    public static string $singular = 'اشتراك';

    public static string $permission = 'packages.manage';

    public static array $with = ['user', 'package'];

    public static function fields(?Model $record): array
    {
        return [
            Field::select('user_id', 'المتدرب')->options(fn () => User::orderBy('name')->pluck('name', 'id')->all())->rules('required|exists:users,id'),
            Field::select('package_id', 'خطة الاشتراك')->options(fn () => Package::where('type', 'subscription')->pluck('title', 'id')->all())->rules('required|exists:packages,id'),
            Field::select('status', 'الحالة')->options(['active' => 'نشط', 'cancelled' => 'ملغى', 'expired' => 'منتهي'])->rules('required')->default('active'),
            Field::datetime('starts_at', 'البداية')->rules('nullable|date'),
            Field::datetime('ends_at', 'النهاية')->rules('nullable|date'),
        ];
    }

    public static function columns(): array
    {
        return ['user.name' => 'المتدرب', 'package.title' => 'الخطة', 'status' => 'الحالة', 'starts_at' => 'البداية', 'ends_at' => 'النهاية'];
    }
}
