<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class TrainingQuestion extends Model
{
    use HasFactory;

    public const TYPES = [
        'single_choice' => 'Single Choice (MCQ)',
        'multiple_choice' => 'Multiple Choice',
        'true_false' => 'True / False',
        'short_answer' => 'Short Answer',
        'coding' => 'Coding Question',
    ];

    protected $fillable = [
        'training_quiz_id',
        'training_course_id',
        'training_lesson_id',
        'seeder_key',
        'source_excerpt',
        'question_type',
        'topic',
        'question_text',
        'explanation',
        'code_language',
        'starter_code',
        'evaluation_guidance',
        'true_false_answer',
        'marks',
        'partial_marks',
        'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'true_false_answer' => 'boolean',
            'marks' => 'integer',
            'partial_marks' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    public function quiz(): BelongsTo
    {
        return $this->belongsTo(TrainingQuiz::class, 'training_quiz_id');
    }

    public function course(): BelongsTo
    {
        return $this->belongsTo(TrainingCourse::class, 'training_course_id');
    }

    public function lesson(): BelongsTo
    {
        return $this->belongsTo(TrainingLesson::class, 'training_lesson_id');
    }

    public function options(): HasMany
    {
        return $this->hasMany(TrainingQuestionOption::class, 'training_question_id')
            ->orderBy('sort_order')
            ->orderBy('id');
    }

    public function isObjective(): bool
    {
        return in_array($this->question_type, ['single_choice', 'multiple_choice', 'true_false'], true);
    }

    public function typeLabel(): string
    {
        return self::TYPES[$this->question_type] ?? $this->question_type;
    }
}
