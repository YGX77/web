<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Campaign extends Model
{
    public const AUDIENCES = [
        'all' => 'جميع المستخدمين',
        'students' => 'المتدربون المسجلون في دورة واحدة على الأقل',
        'no_enrollment' => 'المستخدمون غير المسجلين في أي دورة',
        'course' => 'متدربو دورة محددة',
        'role' => 'دور محدد',
    ];

    public const CHANNELS = ['database' => 'إشعار داخل المنصة', 'mail' => 'البريد الإلكتروني', 'whatsapp' => 'واتساب'];

    protected $guarded = [];

    protected function casts(): array
    {
        return ['channels' => 'array', 'sent_at' => 'datetime'];
    }

    public function course()
    {
        return $this->belongsTo(Course::class);
    }

    public function role()
    {
        return $this->belongsTo(Role::class);
    }
}
