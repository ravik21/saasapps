<?php

namespace App\Services;

use App\Models\TrainingCourse;
use App\Models\TrainingEnrollment;
use App\Models\TrainingLesson;
use App\Models\TrainingLessonProgress;
use App\Models\TrainingModule;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class TrainingProgressService
{
    /**
     * Get ordered published lessons for a published course (excluding draft modules and draft lessons).
     */
    public function orderedPublishedLessons(TrainingCourse $course): Collection
    {
        if (! $course->isPublished()) {
            return collect();
        }

        $modules = $course->relationLoaded('publishedModules')
            ? $course->publishedModules
            : $course->publishedModules()->with(['publishedLessons'])->get();

        return $modules->flatMap(function (TrainingModule $module) {
            return $module->relationLoaded('publishedLessons')
                ? $module->publishedLessons
                : $module->publishedLessons()->get();
        })->values();
    }

    /**
     * Get all completed lesson IDs for a given user.
     */
    public function completedLessonIdsForUser(User $user): Collection
    {
        return TrainingLessonProgress::query()
            ->where('user_id', $user->id)
            ->whereNotNull('completed_at')
            ->pluck('training_lesson_id');
    }

    /**
     * Calculate course progress dynamically from published curriculum.
     */
    public function courseProgress(User $user, TrainingCourse $course, ?Collection $completedLessonIds = null): array
    {
        $publishedLessons = $this->orderedPublishedLessons($course);
        $totalLessons = $publishedLessons->count();

        if ($totalLessons === 0) {
            return [
                'total_lessons' => 0,
                'completed_lessons' => 0,
                'pending_lessons' => 0,
                'percentage' => 0,
                'status_label' => 'Not Started',
            ];
        }

        $completedIds = $completedLessonIds ?? $this->completedLessonIdsForUser($user);
        $publishedIds = $publishedLessons->pluck('id');
        $completedCount = $publishedIds->intersect($completedIds)->count();
        $pendingCount = max(0, $totalLessons - $completedCount);
        $percentage = (int) round(($completedCount / $totalLessons) * 100);

        $statusLabel = 'Not Started';
        if ($completedCount >= $totalLessons) {
            $statusLabel = 'Completed';
        } elseif ($completedCount > 0) {
            $statusLabel = 'In Progress';
        } else {
            // Check if any published lesson was started/accessed
            $hasStarted = TrainingLessonProgress::query()
                ->where('user_id', $user->id)
                ->whereIn('training_lesson_id', $publishedIds)
                ->exists();
            if ($hasStarted) {
                $statusLabel = 'In Progress';
            }
        }

        return [
            'total_lessons' => $totalLessons,
            'completed_lessons' => $completedCount,
            'pending_lessons' => $pendingCount,
            'percentage' => $percentage,
            'status_label' => $statusLabel,
        ];
    }

    /**
     * Calculate module progress dynamically from published lessons in the module.
     */
    public function moduleProgress(User $user, TrainingModule $module, ?Collection $completedLessonIds = null): array
    {
        if (! $module->isPublished()) {
            return [
                'total_lessons' => 0,
                'completed_lessons' => 0,
                'percentage' => 0,
                'is_completed' => false,
            ];
        }

        $publishedLessons = $module->relationLoaded('publishedLessons')
            ? $module->publishedLessons
            : $module->publishedLessons()->get();

        $total = $publishedLessons->count();
        if ($total === 0) {
            return [
                'total_lessons' => 0,
                'completed_lessons' => 0,
                'percentage' => 0,
                'is_completed' => false,
            ];
        }

        $completedIds = $completedLessonIds ?? $this->completedLessonIdsForUser($user);
        $completedCount = $publishedLessons->pluck('id')->intersect($completedIds)->count();
        $percentage = (int) round(($completedCount / $total) * 100);

        return [
            'total_lessons' => $total,
            'completed_lessons' => $completedCount,
            'percentage' => $percentage,
            'is_completed' => $completedCount >= $total,
        ];
    }

    /**
     * Identify the next lesson to resume for Continue Learning.
     * Returns null if all published lessons are completed or none exist.
     */
    public function resolveContinueLesson(User $user, TrainingCourse $course): ?TrainingLesson
    {
        $publishedLessons = $this->orderedPublishedLessons($course);
        if ($publishedLessons->isEmpty()) {
            return null;
        }

        $publishedIds = $publishedLessons->pluck('id');

        // 1. Last accessed incomplete published lesson
        $lastIncomplete = TrainingLessonProgress::query()
            ->where('user_id', $user->id)
            ->whereIn('training_lesson_id', $publishedIds)
            ->whereNull('completed_at')
            ->orderByDesc('last_accessed_at')
            ->first();

        if ($lastIncomplete) {
            return $publishedLessons->firstWhere('id', $lastIncomplete->training_lesson_id);
        }

        // 2. First incomplete published lesson
        $completedIds = TrainingLessonProgress::query()
            ->where('user_id', $user->id)
            ->whereIn('training_lesson_id', $publishedIds)
            ->whereNotNull('completed_at')
            ->pluck('training_lesson_id');

        $firstIncomplete = $publishedLessons->first(function (TrainingLesson $lesson) use ($completedIds) {
            return ! $completedIds->contains($lesson->id);
        });

        return $firstIncomplete;
    }

    /**
     * Record that a trainee accessed a lesson (creates or updates timestamps).
     */
    public function recordLessonAccess(User $user, TrainingLesson $lesson): TrainingLessonProgress
    {
        $now = now();

        $progress = TrainingLessonProgress::firstOrNew([
            'user_id' => $user->id,
            'training_lesson_id' => $lesson->id,
        ]);

        if (! $progress->started_at) {
            $progress->started_at = $now;
        }
        $progress->last_accessed_at = $now;
        $progress->save();

        return $progress;
    }

    /**
     * Mark a published lesson as complete for an enrolled trainee and update course enrollment completion if finished.
     */
    public function markLessonComplete(User $user, TrainingCourse $course, TrainingLesson $lesson): TrainingLessonProgress
    {
        return DB::transaction(function () use ($user, $course, $lesson) {
            $now = now();

            $progress = TrainingLessonProgress::firstOrNew([
                'user_id' => $user->id,
                'training_lesson_id' => $lesson->id,
            ]);

            if (! $progress->started_at) {
                $progress->started_at = $now;
            }
            if (! $progress->completed_at) {
                $progress->completed_at = $now;
            }
            $progress->last_accessed_at = $now;
            $progress->save();

            // Check if all published lessons in the course are now completed
            $stats = $this->courseProgress($user, $course);
            if ($stats['total_lessons'] > 0 && $stats['completed_lessons'] >= $stats['total_lessons']) {
                $enrollment = TrainingEnrollment::query()
                    ->where('user_id', $user->id)
                    ->where('training_course_id', $course->id)
                    ->whereIn('status', [TrainingEnrollment::STATUS_ACTIVE, TrainingEnrollment::STATUS_COMPLETED])
                    ->first();

                if ($enrollment && $enrollment->status !== TrainingEnrollment::STATUS_COMPLETED) {
                    $enrollment->update([
                        'status' => TrainingEnrollment::STATUS_COMPLETED,
                        'completed_at' => $enrollment->completed_at ?? $now,
                    ]);
                }
            }

            return $progress;
        });
    }
}
