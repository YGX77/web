<?php

namespace App\Admin\Resources;

use App\Admin\Field;
use App\Admin\Resource;
use App\Models\Campaign;
use App\Models\Course;
use App\Models\Role;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;

class CampaignResource extends Resource
{
    public static string $model = Campaign::class;

    public static string $label = 'الإشعارات والحملات';

    public static string $singular = 'حملة';

    public static string $permission = 'notifications.manage';

    public static array $searchable = ['title'];

    public static function fields(?Model $record): array
    {
        return [
            Field::text('title', 'العنوان')->rules('required|max:255'),
            Field::textarea('body', 'نص الرسالة')->rules('required|max:2000'),
            Field::url('url', 'رابط (اختياري)')->rules('nullable|url'),
            Field::checklist('channels', 'قنوات الإرسال')->options(Campaign::CHANNELS)->rules('required|array|min:1'),
            Field::select('audience', 'الجمهور')->options(Campaign::AUDIENCES)->rules('required'),
            Field::select('course_id', 'الدورة (عند اختيار متدربي دورة)')->options(fn () => Course::pluck('title', 'id')->all())->rules('nullable|required_if:audience,course|exists:courses,id'),
            Field::select('role_id', 'الدور (عند اختيار دور محدد)')->options(fn () => Role::pluck('label', 'id')->all())->rules('nullable|required_if:audience,role|exists:roles,id'),
        ];
    }

    public static function columns(): array
    {
        return ['title' => 'العنوان', 'audience' => 'الجمهور', 'channels' => 'القنوات', 'status' => 'الحالة', 'recipients_count' => 'المستلمون', 'sent_at' => 'أرسلت في'];
    }

    public static function saving(Model $record, array $data, Request $request): array
    {
        $data['created_by'] ??= $request->user()->id;

        return $data;
    }

    public static function actions(Model $record): array
    {
        return $record->status === 'sent' ? [] : ['إرسال الآن' => 'post:'.route('admin.campaigns.send', $record)];
    }
}
