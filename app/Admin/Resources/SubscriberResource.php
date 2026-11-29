<?php

namespace App\Admin\Resources;

use App\Admin\Field;
use App\Admin\Resource;
use App\Models\Subscriber;
use Illuminate\Database\Eloquent\Model;

class SubscriberResource extends Resource
{
    public static string $model = Subscriber::class;

    public static string $label = 'مشتركو النشرة البريدية';

    public static string $singular = 'مشترك';

    public static string $permission = 'notifications.manage';

    public static array $searchable = ['email'];

    public static function fields(?Model $record): array
    {
        return [
            Field::email('email', 'البريد الإلكتروني')->rules('required|email|unique:subscribers,email,'.($record?->id ?? 'NULL')),
            Field::checkbox('is_active', 'مشترك')->default(true),
        ];
    }

    public static function columns(): array
    {
        return ['email' => 'البريد', 'is_active' => 'مشترك', 'created_at' => 'تاريخ الاشتراك'];
    }
}
