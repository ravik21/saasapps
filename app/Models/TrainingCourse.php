<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;

class TrainingCourse extends Model
{
    use HasFactory;

    public const STATUS_DRAFT = 'draft';
    public const STATUS_PUBLISHED = 'published';

    public const DIFFICULTIES = [
        'Beginner',
        'Intermediate',
        'Advanced',
    ];

    protected $fillable = [
        'title',
        'slug',
        'technology',
        'short_description',
        'description',
        'thumbnail_path',
        'difficulty',
        'duration_minutes',
        'learning_objectives',
        'prerequisites',
        'sort_order',
        'status',
        'published_at',
    ];

    protected function casts(): array
    {
        return [
            'learning_objectives' => 'array',
            'prerequisites' => 'array',
            'duration_minutes' => 'integer',
            'sort_order' => 'integer',
            'published_at' => 'datetime',
        ];
    }

    public function modules(): HasMany
    {
        return $this->hasMany(TrainingModule::class, 'training_course_id')
            ->orderBy('sort_order')
            ->orderBy('id');
    }

    public function publishedModules(): HasMany
    {
        return $this->modules()->where('status', self::STATUS_PUBLISHED);
    }

    public function lessons(): HasManyThrough
    {
        return $this->hasManyThrough(
            TrainingLesson::class,
            TrainingModule::class,
            'training_course_id',
            'training_module_id'
        );
    }

    public function enrollments(): HasMany
    {
        return $this->hasMany(TrainingEnrollment::class, 'training_course_id');
    }

    public function assignments(): HasMany
    {
        return $this->hasMany(TrainingAssignment::class, 'training_course_id')
            ->orderBy('sort_order')
            ->orderBy('id');
    }

    public function quizzes(): HasMany
    {
        return $this->hasMany(TrainingQuiz::class, 'training_course_id')
            ->orderBy('sort_order')
            ->orderBy('id');
    }

    public function scopePublished(Builder $query): Builder
    {
        return $query->where('status', self::STATUS_PUBLISHED);
    }

    public function isPublished(): bool
    {
        return $this->status === self::STATUS_PUBLISHED;
    }

    public function hasPublishedCurriculum(): bool
    {
        return $this->publishedModules()
            ->whereHas('lessons', function (Builder $query) {
                $query->where('status', self::STATUS_PUBLISHED);
            })
            ->exists();
    }

    public function formattedDuration(): string
    {
        $minutes = (int) $this->duration_minutes;
        if ($minutes <= 0) {
            return 'Not set';
        }

        $hours = intdiv($minutes, 60);
        $remainingMinutes = $minutes % 60;

        if ($hours > 0 && $remainingMinutes > 0) {
            return "{$hours}h {$remainingMinutes}m";
        }

        if ($hours > 0) {
            return "{$hours}h";
        }

        return "{$remainingMinutes} mins";
    }
}
