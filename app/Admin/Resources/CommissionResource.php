<?php

namespace App\Admin\Resources;

use App\Admin\Field;
use App\Admin\Resource;
use App\Models\Commission;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;

class CommissionResource extends Resource
{
    public static string $model = Commission::class;

    public static string $label = 'العمولات';

    public static string $singular = 'عمولة';

    public static string $permission = 'affiliates.manage';

    public static array $with = ['affiliate.user', 'order'];

    public static bool $canCreate = false;

    public static bool $canDelete = false;

    public static function fields(?Model $record): array
    {
        return [
            Field::select('status', 'الحالة')->options(Commission::STATUSES)->rules('required'),
            Field::number('amount', 'المبلغ')->rules('required|numeric|min:0'),
        ];
    }

    public static function columns(): array
    {
        return ['affiliate.user.name' => 'المسوق', 'order.number' => 'الطلب', 'amount' => 'المبلغ', 'rate' => 'النسبة %', 'status' => 'الحالة', 'created_at' => 'التاريخ', 'paid_at' => 'تاريخ الصرف'];
    }

    public static function filters(): array
    {
        return ['status' => ['label' => 'الحالة', 'options' => Commission::STATUSES]];
    }

    public static function scope(Builder $query, Request $request): Builder
    {
        return $request->filled('affiliate_id') ? $query->where('affiliate_id', $request->integer('affiliate_id')) : $query;
    }

    public static function saving(Model $record, array $data, Request $request): array
    {
        if ($data['status'] === 'paid' && ! $record->paid_at) {
            $data['paid_at'] = now();
        }

        return $data;
    }

    public static function actions(Model $record): array
    {
        return match ($record->status) {
            'pending' => ['اعتماد' => 'post:'.route('admin.commissions.status', [$record, 'status' => 'approved'])],
            'approved' => ['تسجيل كمدفوعة' => 'post:'.route('admin.commissions.status', [$record, 'status' => 'paid'])],
            default => [],
        };
    }
}
