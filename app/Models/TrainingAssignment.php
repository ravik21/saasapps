<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class TrainingAssignment extends Model
{
    use HasFactory;

    public const STATUS_DRAFT = 'draft';
    public const STATUS_PUBLISHED = 'published';

    public const TYPES = [
        'practical_task' => 'Practical Task',
        'coding_task' => 'Coding Task',
        'project' => 'Project',
    ];

    public const SUBMISSION_TYPES = [
        'text' => 'Text Response',
        'code' => 'Code Submission',
        'file' => 'File Upload',
        'text_file' => 'Text + File Upload',
    ];

    protected $fillable = [
        'training_course_id',
        'training_module_id',
        'training_lesson_id',
        'title',
        'slug',
        'short_description',
        'instructions',
        'assignment_type',
        'max_marks',
        'passing_marks',
        'due_date',
        'estimated_minutes',
        'difficulty',
        'attachment_path',
        'accepted_submission_types',
        'max_upload_size_kb',
        'max_attempts',
        'allow_resubmission',
        'allow_late_submission',
        'status',
        'published_at',
        'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'due_date' => 'datetime',
            'accepted_submission_types' => 'array',
            'max_marks' => 'integer',
            'passing_marks' => 'integer',
            'estimated_minutes' => 'integer',
            'max_upload_size_kb' => 'integer',
            'max_attempts' => 'integer',
            'allow_resubmission' => 'boolean',
            'allow_late_submission' => 'boolean',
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

    public function submissions(): HasMany
    {
        return $this->hasMany(TrainingAssignmentSubmission::class, 'training_assignment_id')
            ->orderByDesc('attempt_number');
    }

    public function scopePublished(Builder $query): Builder
    {
        return $query->where('status', self::STATUS_PUBLISHED);
    }

    public function isPublished(): bool
    {
        return $this->status === self::STATUS_PUBLISHED;
    }

    public function scopeLabel(): string
    {
        if ($this->lesson) {
            return "{$this->course?->title} › {$this->module?->title} › {$this->lesson->title}";
        }
        if ($this->module) {
            return "{$this->course?->title} › {$this->module->title}";
        }

        return "{$this->course?->title} (Course-level)";
    }
}
