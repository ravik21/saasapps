<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TrainingLesson extends Model
{
    use HasFactory;

    public const STATUS_DRAFT = 'draft';
    public const STATUS_PUBLISHED = 'published';

    public const TYPES = [
        'article' => 'Article',
        'video' => 'Video',
        'practical_task' => 'Practical Task',
    ];

    public const BLOCK_TYPES = [
        'heading',
        'paragraph',
        'bullet_list',
        'numbered_list',
        'code',
        'image',
        'quote',
        'external_link',
    ];

    protected $fillable = [
        'training_module_id',
        'title',
        'slug',
        'short_description',
        'lesson_type',
        'content',
        'video_url',
        'resource_path',
        'duration_minutes',
        'sort_order',
        'status',
        'published_at',
    ];

    protected function casts(): array
    {
        return [
            'content' => 'array',
            'duration_minutes' => 'integer',
            'sort_order' => 'integer',
            'published_at' => 'datetime',
        ];
    }

    public function module(): BelongsTo
    {
        return $this->belongsTo(TrainingModule::class, 'training_module_id');
    }

    public function progressRecords()
    {
        return $this->hasMany(TrainingLessonProgress::class, 'training_lesson_id');
    }

    public function assignments()
    {
        return $this->hasMany(TrainingAssignment::class, 'training_lesson_id');
    }

    public function quizzes()
    {
        return $this->hasMany(TrainingQuiz::class, 'training_lesson_id');
    }

    public function scopePublished(Builder $query): Builder
    {
        return $query->where('status', self::STATUS_PUBLISHED);
    }

    public function isPublished(): bool
    {
        return $this->status === self::STATUS_PUBLISHED;
    }

    public function typeLabel(): string
    {
        return self::TYPES[$this->lesson_type] ?? 'Article';
    }
}
