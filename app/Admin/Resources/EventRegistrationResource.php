<?php

namespace App\Admin\Resources;

use App\Admin\Field;
use App\Admin\Resource;
use App\Models\Event;
use App\Models\EventRegistration;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;

class EventRegistrationResource extends Resource
{
    public static string $model = EventRegistration::class;

    public static string $label = 'تسجيلات الفعاليات';

    public static string $singular = 'تسجيل';

    public static string $permission = 'events.manage';

    public static array $with = ['event'];

    public static array $searchable = ['name', 'email', 'phone'];

    public static function fields(?Model $record): array
    {
        return [
            Field::select('event_id', 'الفعالية')->options(fn () => Event::pluck('title', 'id')->all())->rules('required|exists:events,id'),
            Field::text('name', 'الاسم')->rules('required|max:255'),
            Field::email('email', 'البريد')->rules('required|email'),
            Field::text('phone', 'الهاتف')->rules('nullable|max:30'),
            Field::select('status', 'الحالة')->options(['registered' => 'مسجل', 'attended' => 'حضر', 'cancelled' => 'ملغى'])->rules('required')->default('registered'),
        ];
    }

    public static function columns(): array
    {
        return ['event.title' => 'الفعالية', 'name' => 'الاسم', 'email' => 'البريد', 'phone' => 'الهاتف', 'status' => 'الحالة', 'created_at' => 'التاريخ'];
    }

    public static function filters(): array
    {
        return ['event_id' => ['label' => 'الفعالية', 'options' => Event::pluck('title', 'id')->all()]];
    }
}
