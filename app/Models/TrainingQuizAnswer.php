<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TrainingQuizAnswer extends Model
{
    use HasFactory;

    protected $fillable = [
        'training_quiz_attempt_id',
        'training_question_id',
        'selected_option_ids',
        'boolean_answer',
        'text_answer',
        'code_answer',
        'code_language',
        'is_correct',
        'marks_awarded',
        'needs_manual_review',
        'reviewer_feedback',
    ];

    protected function casts(): array
    {
        return [
            'selected_option_ids' => 'array',
            'boolean_answer' => 'boolean',
            'is_correct' => 'boolean',
            'marks_awarded' => 'float',
            'needs_manual_review' => 'boolean',
        ];
    }

    public function attempt(): BelongsTo
    {
        return $this->belongsTo(TrainingQuizAttempt::class, 'training_quiz_attempt_id');
    }

    public function question(): BelongsTo
    {
        return $this->belongsTo(TrainingQuestion::class, 'training_question_id');
    }
}
