<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TrainingAssignmentSubmission extends Model
{
    use HasFactory;

    public const STATUS_SUBMITTED = 'submitted';
    public const STATUS_UNDER_REVIEW = 'under_review';
    public const STATUS_REVISION_REQUESTED = 'revision_requested';
    public const STATUS_GRADED = 'graded';
    public const STATUS_REJECTED = 'rejected';

    public const STATUSES = [
        self::STATUS_SUBMITTED => 'Submitted',
        self::STATUS_UNDER_REVIEW => 'Under Review',
        self::STATUS_REVISION_REQUESTED => 'Revision Requested',
        self::STATUS_GRADED => 'Graded',
        self::STATUS_REJECTED => 'Rejected',
    ];

    protected $fillable = [
        'training_assignment_id',
        'user_id',
        'attempt_number',
        'submission_type',
        'text_response',
        'code_submission',
        'code_language',
        'file_path',
        'original_filename',
        'status',
        'is_late',
        'submitted_at',
        'reviewed_by',
        'marks_awarded',
        'feedback',
        'reviewed_at',
    ];

    protected function casts(): array
    {
        return [
            'attempt_number' => 'integer',
            'is_late' => 'boolean',
            'submitted_at' => 'datetime',
            'marks_awarded' => 'float',
            'reviewed_at' => 'datetime',
        ];
    }

    public function assignment(): BelongsTo
    {
        return $this->belongsTo(TrainingAssignment::class, 'training_assignment_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    public function statusLabel(): string
    {
        return self::STATUSES[$this->status] ?? ucfirst($this->status);
    }

    public function isPassed(): ?bool
    {
        if ($this->status !== self::STATUS_GRADED || $this->marks_awarded === null) {
            return null;
        }

        return $this->marks_awarded >= (float) ($this->assignment?->passing_marks ?? 0);
    }
}
