<?php

namespace Database\Seeders;

use App\Models\TrainingCourse;
use App\Models\TrainingLesson;
use App\Models\TrainingModule;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class TrainingFullCurriculumSeeder extends Seeder
{
    /**
     * Populate all 6 core technology courses with complete Beginner-to-Advanced
     * curriculum, practical exercises, and progressive projects idempotently.
     */
    public function run(): void
    {
        $files = [
            __DIR__ . '/data/php.php',
            __DIR__ . '/data/javascript.php',
            __DIR__ . '/data/vue_js.php',
            __DIR__ . '/data/next_js.php',
            __DIR__ . '/data/html.php',
            __DIR__ . '/data/css.php',
        ];

        DB::transaction(function () use ($files) {
            foreach ($files as $sortIndex => $filePath) {
                if (! file_exists($filePath)) {
                    continue;
                }

                $data = require $filePath;

                $course = TrainingCourse::firstOrNew(['slug' => $data['slug']]);
                $existingStatus = $course->exists ? $course->status : TrainingCourse::STATUS_DRAFT;
                $existingPublishedAt = $course->exists ? $course->published_at : null;

                $course->fill([
                    'title' => $data['title'],
                    'technology' => $data['technology'],
                    'difficulty' => $data['difficulty'],
                    'duration_minutes' => $data['duration_minutes'],
                    'short_description' => $data['short_description'],
                    'description' => $data['description'],
                    'learning_objectives' => $data['learning_objectives'],
                    'prerequisites' => $data['prerequisites'],
                    'sort_order' => $course->exists ? $course->sort_order : ($sortIndex + 1),
                    'status' => $existingStatus,
                    'published_at' => $existingPublishedAt,
                ]);
                $course->save();

                $newModuleSlugs = array_column($data['modules'], 'slug');

                // Remove old unedited stub modules that have no progress, assignments, quizzes, or expanded content
                $course->modules()
                    ->whereNotIn('slug', $newModuleSlugs)
                    ->with(['lessons.progressRecords', 'lessons.assignments', 'lessons.quizzes'])
                    ->withCount(['assignments', 'quizzes'])
                    ->get()
                    ->each(function (TrainingModule $oldModule) {
                        if ($oldModule->assignments_count > 0 || $oldModule->quizzes_count > 0) {
                            return;
                        }

                        $hasProtectedLesson = $oldModule->lessons->contains(function (TrainingLesson $l) {
                            return count($l->content ?? []) > 4
                                || $l->progressRecords->isNotEmpty()
                                || $l->assignments->isNotEmpty()
                                || $l->quizzes->isNotEmpty();
                        });

                        if (! $hasProtectedLesson) {
                            $oldModule->delete();
                        }
                    });

                $nextModuleOrder = (int) $course->modules()->max('sort_order');

                foreach ($data['modules'] as $modIndex => $modData) {
                    $module = TrainingModule::firstOrNew([
                        'training_course_id' => $course->id,
                        'slug' => $modData['slug'],
                    ]);

                    if (! $module->exists) {
                        $nextModuleOrder++;
                        $module->fill([
                            'title' => $modData['title'],
                            'short_description' => $modData['short_description'],
                            'learning_objectives' => $modData['learning_objectives'] ?? [],
                            'sort_order' => max($modIndex + 1, $nextModuleOrder),
                            'status' => $course->status,
                            'published_at' => $course->isPublished() ? ($course->published_at ?? now()) : null,
                        ]);
                        $module->save();
                    } else {
                        $module->fill([
                            'title' => $modData['title'],
                            'short_description' => $modData['short_description'],
                            'learning_objectives' => $modData['learning_objectives'] ?? $module->learning_objectives,
                        ]);
                        if ($module->isDirty()) {
                            $module->save();
                        }
                    }

                    $newLessonSlugs = array_column($modData['lessons'], 'slug');
                    $module->lessons()
                        ->whereNotIn('slug', $newLessonSlugs)
                        ->withCount(['progressRecords', 'assignments', 'quizzes'])
                        ->get()
                        ->each(function (TrainingLesson $oldLesson) {
                            if (
                                count($oldLesson->content ?? []) <= 4
                                && $oldLesson->progress_records_count === 0
                                && $oldLesson->assignments_count === 0
                                && $oldLesson->quizzes_count === 0
                            ) {
                                $oldLesson->delete();
                            }
                        });

                    $nextLessonOrder = (int) $module->lessons()->max('sort_order');

                    foreach ($modData['lessons'] as $lessonData) {
                        $lesson = TrainingLesson::firstOrNew([
                            'training_module_id' => $module->id,
                            'slug' => $lessonData['slug'],
                        ]);

                        if (! $lesson->exists) {
                            $nextLessonOrder++;
                            $lesson->fill([
                                'title' => $lessonData['title'],
                                'short_description' => $lessonData['short_description'],
                                'lesson_type' => $lessonData['lesson_type'] ?? 'article',
                                'content' => $lessonData['content'],
                                'duration_minutes' => $lessonData['duration_minutes'] ?? 25,
                                'sort_order' => $nextLessonOrder,
                                'status' => $module->status,
                                'published_at' => $module->isPublished() ? ($module->published_at ?? now()) : null,
                            ]);
                            $lesson->save();
                        } elseif (
                            count($lesson->content ?? []) <= 4
                            || collect($lesson->content ?? [])->contains(fn ($b) => ($b['type'] ?? '') === 'code' && ($b['language'] ?? '') === 'text')
                        ) {
                            // Upgrade empty or stub seeded lessons while preserving manually expanded Admin lessons (> 4 blocks)
                            $lesson->fill([
                                'title' => $lessonData['title'],
                                'short_description' => $lessonData['short_description'],
                                'lesson_type' => $lessonData['lesson_type'] ?? $lesson->lesson_type,
                                'content' => $lessonData['content'],
                                'duration_minutes' => $lessonData['duration_minutes'] ?? $lesson->duration_minutes,
                            ]);
                            if ($lesson->isDirty()) {
                                $lesson->save();
                            }
                        }
                    }
                }
            }
        });

        $this->call(TrainingChapterQuizSeeder::class);
    }
}
