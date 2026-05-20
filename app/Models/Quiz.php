<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Quiz extends Model
{
    protected $fillable = [
        'title', 'subject_id', 'class_id', 'teacher_id',
        'start_date', 'deadline', 'total_marks',
        'is_result_published', 'result_published_at',
    ];

    protected $casts = [
        'start_date'          => 'datetime',
        'deadline'            => 'datetime',
        'is_result_published' => 'boolean',
        'result_published_at' => 'datetime',
    ];

    public function subject()
    {
        return $this->belongsTo(Subject::class);
    }

    public function class()
    {
        return $this->belongsTo(SchoolClass::class, 'class_id');
    }

    public function teacher()
    {
        return $this->belongsTo(Teacher::class);
    }

    public function questions()
    {
        return $this->belongsToMany(Question::class, 'quiz_questions');
    }

    public function attempts()
    {
        return $this->hasMany(QuizAttempt::class);
    }

    public function isExpired(): bool
    {
        return now()->greaterThan($this->deadline);
    }

    public function isStarted(): bool
    {
        if (!$this->start_date) {
            return true;
        }
        return now()->greaterThanOrEqualTo($this->start_date);
    }

    /**
     * Check if result is visible for a specific attempt.
     * A student can see their result only if the result was published
     * AFTER they made their attempt (attempt.created_at <= result_published_at).
     */
    public function isResultVisibleForAttempt($attemptCreatedAt): bool
    {
        if (!$this->result_published_at) {
            return false;
        }
        return $attemptCreatedAt <= $this->result_published_at;
    }

    /**
     * Returns true if at least one student's attempt is still "awaiting" —
     * meaning the result has never been published, OR their attempt was
     * submitted AFTER the last publish timestamp (so they haven't seen it yet).
     *
     * Requires the `attempts` relationship to be loaded.
     */
    public function hasAwaitingStudents(): bool
    {
        if ($this->attempts->count() === 0) {
            return false;
        }
        if (!$this->result_published_at) {
            // Never published — every attempt is awaiting.
            return true;
        }
        // At least one attempt came in AFTER the last publish → still awaiting.
        return $this->attempts->contains(
            fn($a) => $a->created_at > $this->result_published_at
        );
    }
}
