<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Quiz extends Model
{
    protected $guarded = [];

    protected function casts(): array
    {
        return ['is_final' => 'boolean', 'is_required' => 'boolean'];
    }

    public function course()
    {
        return $this->belongsTo(Course::class);
    }

    public function module()
    {
        return $this->belongsTo(Module::class);
    }

    public function questions()
    {
        return $this->hasMany(Question::class)->orderBy('position')->orderBy('id');
    }

    public function attempts()
    {
        return $this->hasMany(QuizAttempt::class);
    }

    public function passedBy(User $user): bool
    {
        return $this->attempts()->where('user_id', $user->id)->where('passed', true)->exists();
    }

    public function attemptsLeft(User $user): ?int
    {
        if (! $this->max_attempts) {
            return null;
        }

        return max(0, $this->max_attempts - $this->attempts()->where('user_id', $user->id)->whereNotNull('submitted_at')->count());
    }
}
