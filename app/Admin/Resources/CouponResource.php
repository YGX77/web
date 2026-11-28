<?php

namespace App\Admin\Resources;

use App\Admin\Field;
use App\Admin\Resource;
use App\Models\Affiliate;
use App\Models\Coupon;
use App\Models\Course;
use App\Models\Package;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;

class CouponResource extends Resource
{
    public static string $model = Coupon::class;

    public static string $label = 'كوبونات الخصم والعروض';

    public static string $singular = 'كوبون';

    public static string $permission = 'coupons.manage';

    public static array $searchable = ['code'];

    public static function fields(?Model $record): array
    {
        return [
            Field::text('code', 'الكود')->rules('required|alpha_dash|max:50|unique:coupons,code,'.($record?->id ?? 'NULL')),
            Field::select('type', 'نوع الخصم')->options(['percent' => 'نسبة مئوية %', 'fixed' => 'مبلغ ثابت'])->rules('required'),
            Field::number('value', 'القيمة')->rules('required|numeric|min:0'),
            Field::select('course_id', 'خاص بدورة')->options(fn () => Course::pluck('title', 'id')->all())->rules('nullable|exists:courses,id')->help('فارغ = جميع الدورات'),
            Field::select('package_id', 'خاص بباقة')->options(fn () => Package::pluck('title', 'id')->all())->rules('nullable|exists:packages,id'),
            Field::select('affiliate_id', 'مرتبط بمسوق')->options(fn () => Affiliate::with('user')->get()->mapWithKeys(fn ($a) => [$a->id => $a->user->name.' ('.$a->code.')'])->all())->rules('nullable|exists:affiliates,id'),
            Field::number('min_total', 'الحد الأدنى للطلب')->rules('nullable|numeric|min:0'),
            Field::number('max_uses', 'الحد الأقصى للاستخدام')->rules('nullable|integer|min:1'),
            Field::number('max_uses_per_user', 'مرات الاستخدام لكل متدرب')->rules('nullable|integer|min:1')->default(1),
            Field::datetime('starts_at', 'يبدأ في')->rules('nullable|date'),
            Field::datetime('expires_at', 'ينتهي في')->rules('nullable|date'),
            Field::checkbox('is_active', 'مفعل')->default(true),
        ];
    }

    public static function columns(): array
    {
        return ['code' => 'الكود', 'type' => 'النوع', 'value' => 'القيمة', 'used_count' => 'الاستخدام', 'expires_at' => 'ينتهي', 'is_active' => 'مفعل'];
    }

    public static function saving(Model $record, array $data, Request $request): array
    {
        $data['code'] = strtoupper($data['code']);
        if ($data['type'] === 'percent' && $data['value'] > 100) {
            $data['value'] = 100;
        }

        return $data;
    }
}
