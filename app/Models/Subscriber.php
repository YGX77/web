<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Newsletter subscriber (footer form). */
class Subscriber extends Model
{
    protected $guarded = [];

    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
