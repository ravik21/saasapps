<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class TrainingQuizAttempt extends Model
{
    use HasFactory;

    public const STATUS_IN_PROGRESS = 'in_progress';
    public const STATUS_PENDING_REVIEW = 'pending_review';
    public const STATUS_EVALUATED = 'evaluated';
    public const STATUS_EXPIRED = 'expired';

    protected $fillable = [
        'training_quiz_id',
        'user_id',
        'attempt_number',
        'question_order',
        'started_at',
        'expires_at',
        'submitted_at',
        'status',
        'score',
        'total_marks',
        'percentage',
        'is_passed',
        'evaluated_by',
        'evaluated_at',
        'feedback',
    ];

    protected function casts(): array
    {
        return [
            'attempt_number' => 'integer',
            'question_order' => 'array',
            'started_at' => 'datetime',
            'expires_at' => 'datetime',
            'submitted_at' => 'datetime',
            'score' => 'float',
            'total_marks' => 'integer',
            'percentage' => 'float',
            'is_passed' => 'boolean',
            'evaluated_at' => 'datetime',
        ];
    }

    public function quiz(): BelongsTo
    {
        return $this->belongsTo(TrainingQuiz::class, 'training_quiz_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function evaluator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'evaluated_by');
    }

    public function answers(): HasMany
    {
        return $this->hasMany(TrainingQuizAnswer::class, 'training_quiz_attempt_id');
    }

    public function isExpired(): bool
    {
        return $this->expires_at !== null && now()->greaterThan($this->expires_at);
    }

    public function isEvaluated(): bool
    {
        return $this->status === self::STATUS_EVALUATED;
    }
}
