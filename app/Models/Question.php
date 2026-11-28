<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Question extends Model
{
    public const TYPES = ['single' => 'اختيار واحد', 'multiple' => 'اختيار متعدد', 'true_false' => 'صح / خطأ'];

    protected $guarded = [];

    protected function casts(): array
    {
        return ['options' => 'array', 'correct' => 'array'];
    }

    public function quiz()
    {
        return $this->belongsTo(Quiz::class);
    }

    /** @param  array<int>|int|null  $answer */
    public function isCorrect($answer): bool
    {
        $given = collect((array) $answer)->map(fn ($v) => (int) $v)->sort()->values()->all();
        $correct = collect($this->correct)->map(fn ($v) => (int) $v)->sort()->values()->all();

        return $given === $correct;
    }
}
