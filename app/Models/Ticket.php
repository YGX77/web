<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Ticket extends Model
{
    public const DEPARTMENTS = ['technical' => 'الدعم الفني', 'administrative' => 'الشؤون الإدارية', 'academic' => 'الاستفسارات العلمية', 'billing' => 'المدفوعات'];

    public const STATUSES = ['open' => 'مفتوحة', 'answered' => 'تم الرد', 'closed' => 'مغلقة'];

    protected $guarded = [];

    protected function casts(): array
    {
        return ['last_reply_at' => 'datetime'];
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function course()
    {
        return $this->belongsTo(Course::class);
    }

    public function assignee()
    {
        return $this->belongsTo(User::class, 'assigned_to');
    }

    public function replies()
    {
        return $this->hasMany(TicketReply::class)->oldest();
    }
}
