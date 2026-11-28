<?php

namespace App\Admin\Resources;

use App\Admin\Field;
use App\Admin\Resource;
use App\Models\Affiliate;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;

class AffiliateResource extends Resource
{
    public static string $model = Affiliate::class;

    public static string $label = 'المسوقون بالعمولة';

    public static string $singular = 'مسوق';

    public static string $permission = 'affiliates.manage';

    public static array $with = ['user'];

    public static array $searchable = ['code'];

    public static function fields(?Model $record): array
    {
        return [
            Field::select('user_id', 'المستخدم')->options(fn () => User::orderBy('name')->get()->mapWithKeys(fn ($u) => [$u->id => "{$u->name} — {$u->email}"])->all())
                ->rules('required|exists:users,id|unique:affiliates,user_id,'.($record?->id ?? 'NULL')),
            Field::text('code', 'كود الإحالة')->rules('nullable|alpha_dash|max:30|unique:affiliates,code,'.($record?->id ?? 'NULL'))->help('يُنشأ تلقائياً عند تركه فارغاً'),
            Field::number('commission_rate', 'نسبة العمولة %')->rules('required|numeric|min:0|max:100')->default(config('lms.affiliate.default_rate')),
            Field::select('status', 'الحالة')->options(['pending' => 'بانتظار الموافقة', 'active' => 'نشط', 'suspended' => 'موقوف'])->rules('required')->default('active'),
            Field::text('payout_method', 'طريقة صرف العمولة')->rules('nullable|max:255'),
            Field::textarea('payout_details', 'بيانات الصرف')->rules('nullable'),
        ];
    }

    public static function columns(): array
    {
        return ['user.name' => 'المسوق', 'code' => 'الكود', 'commission_rate' => 'النسبة %', 'clicks' => 'النقرات', 'orders_count' => 'الطلبات', 'pending_total' => 'معلقة', 'approved_total' => 'مستحقة', 'paid_total' => 'مدفوعة', 'status' => 'الحالة'];
    }

    public static function scope(Builder $query, Request $request): Builder
    {
        return $query->withCount('orders')
            ->withSum(['commissions as pending_total' => fn ($q) => $q->where('status', 'pending')], 'amount')
            ->withSum(['commissions as approved_total' => fn ($q) => $q->where('status', 'approved')], 'amount')
            ->withSum(['commissions as paid_total' => fn ($q) => $q->where('status', 'paid')], 'amount');
    }

    public static function actions(Model $record): array
    {
        return ['العمولات' => route('admin.resources.index', ['commissions', 'affiliate_id' => $record->id])];
    }
}
