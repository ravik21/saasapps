<?php

namespace App\Http\Controllers\Admin\Concerns;

use App\Models\TrainingLesson;
use App\Models\TrainingModule;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

trait ManagesTrainingCurriculum
{
    /**
     * Resolve a URL-safe slug from an explicit slug input or the title.
     */
    protected function resolveSlug(Request $request): string
    {
        $rawSlug = trim((string) $request->input('slug', ''));

        return $rawSlug !== '' ? Str::slug($rawSlug) : Str::slug((string) $request->input('title', ''));
    }

    /**
     * Split a newline-delimited textarea value into a clean array of non-empty trimmed lines.
     */
    protected function parseLineList(string $raw): array
    {
        $lines = preg_split('/\r\n|\r|\n/', $raw) ?: [];

        return array_values(array_filter(array_map('trim', $lines), fn ($line) => $line !== ''));
    }

    /**
     * Base query for users holding the Trainee role.
     */
    protected function traineesQuery(): Builder
    {
        return User::whereHas('roles', function ($query) {
            $query->where('name', 'Trainee');
        });
    }

    /**
     * Ensure optional module and lesson IDs belong to the selected course and module.
     */
    protected function validateScopeHierarchy(
        int $courseId,
        ?int $moduleId,
        ?int $lessonId,
        string $entityLabel = 'item'
    ): void {
        if ($moduleId !== null) {
            $module = TrainingModule::find($moduleId);
            if (! $module || (int) $module->training_course_id !== $courseId) {
                throw ValidationException::withMessages([
                    'training_module_id' => 'Selected module does not belong to the selected course.',
                ]);
            }
        }

        if ($lessonId !== null) {
            if ($moduleId === null) {
                throw ValidationException::withMessages([
                    'training_lesson_id' => "A module must be selected when attaching {$entityLabel} to a lesson.",
                ]);
            }

            $lesson = TrainingLesson::find($lessonId);
            if (! $lesson || (int) $lesson->training_module_id !== $moduleId) {
                throw ValidationException::withMessages([
                    'training_lesson_id' => 'Selected lesson does not belong to the selected module.',
                ]);
            }
        }
    }
}
