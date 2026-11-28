<?php

namespace App\Models;

use App\Models\Concerns\HasSlug;
use Illuminate\Database\Eloquent\Model;

class Category extends Model
{
    use HasSlug;

    protected $guarded = [];

    public function courses()
    {
        return $this->hasMany(Course::class);
    }
}
