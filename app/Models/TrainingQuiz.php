<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class TrainingQuiz extends Model
{
    use HasFactory;

    public const STATUS_DRAFT = 'draft';

    public const STATUS_PUBLISHED = 'published';

    protected $fillable = [
        'training_course_id',
        'training_module_id',
        'training_lesson_id',
        'is_chapter_quiz',
        'seeder_key',
        'title',
        'slug',
        'description',
        'time_limit_minutes',
        'total_marks',
        'passing_marks',
        'max_attempts',
        'randomize_questions',
        'randomize_options',
        'show_results_after_submission',
        'show_correct_answers',
        'status',
        'published_at',
        'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'time_limit_minutes' => 'integer',
            'total_marks' => 'integer',
            'passing_marks' => 'integer',
            'max_attempts' => 'integer',
            'is_chapter_quiz' => 'boolean',
            'randomize_questions' => 'boolean',
            'randomize_options' => 'boolean',
            'show_results_after_submission' => 'boolean',
            'show_correct_answers' => 'boolean',
            'published_at' => 'datetime',
            'sort_order' => 'integer',
        ];
    }

    public function course(): BelongsTo
    {
        return $this->belongsTo(TrainingCourse::class, 'training_course_id');
    }

    public function module(): BelongsTo
    {
        return $this->belongsTo(TrainingModule::class, 'training_module_id');
    }

    public function lesson(): BelongsTo
    {
        return $this->belongsTo(TrainingLesson::class, 'training_lesson_id');
    }

    public function questions(): HasMany
    {
        return $this->hasMany(TrainingQuestion::class, 'training_quiz_id')
            ->orderBy('sort_order')
            ->orderBy('id');
    }

    public function attempts(): HasMany
    {
        return $this->hasMany(TrainingQuizAttempt::class, 'training_quiz_id')
            ->orderByDesc('attempt_number');
    }

    public function scopePublished(Builder $query): Builder
    {
        return $query->where('status', self::STATUS_PUBLISHED);
    }

    public function scopeChapterBased(Builder $query): Builder
    {
        return $query->where('is_chapter_quiz', true);
    }

    public function isPublished(): bool
    {
        return $this->status === self::STATUS_PUBLISHED;
    }

    public function recalculateTotalMarks(): void
    {
        $this->update([
            'total_marks' => (int) $this->questions()->sum('marks'),
        ]);
    }
}
