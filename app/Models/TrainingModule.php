<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class TrainingModule extends Model
{
    use HasFactory;

    public const STATUS_DRAFT = 'draft';
    public const STATUS_PUBLISHED = 'published';

    protected $fillable = [
        'training_course_id',
        'title',
        'slug',
        'short_description',
        'description',
        'learning_objectives',
        'sort_order',
        'status',
        'published_at',
    ];

    protected function casts(): array
    {
        return [
            'learning_objectives' => 'array',
            'sort_order' => 'integer',
            'published_at' => 'datetime',
        ];
    }

    public function course(): BelongsTo
    {
        return $this->belongsTo(TrainingCourse::class, 'training_course_id');
    }

    public function lessons(): HasMany
    {
        return $this->hasMany(TrainingLesson::class, 'training_module_id')
            ->orderBy('sort_order')
            ->orderBy('id');
    }

    public function publishedLessons(): HasMany
    {
        return $this->lessons()->where('status', self::STATUS_PUBLISHED);
    }

    public function assignments(): HasMany
    {
        return $this->hasMany(TrainingAssignment::class, 'training_module_id');
    }

    public function quizzes(): HasMany
    {
        return $this->hasMany(TrainingQuiz::class, 'training_module_id');
    }

    public function scopePublished(Builder $query): Builder
    {
        return $query->where('status', self::STATUS_PUBLISHED);
    }

    public function isPublished(): bool
    {
        return $this->status === self::STATUS_PUBLISHED;
    }
}
