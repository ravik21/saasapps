<?php

namespace Database\Seeders;

use App\Models\TrainingCourse;
use App\Models\TrainingLesson;
use App\Models\TrainingModule;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class TrainingCurriculumSeeder extends Seeder
{
    /**
     * Populate the six core technology courses with structured modules and lessons idempotently.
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
                            'sort_order' => $modIndex + 1 > $nextModuleOrder ? $modIndex + 1 : $nextModuleOrder,
                            'status' => $course->status,
                            'published_at' => $course->isPublished() ? ($course->published_at ?? now()) : null,
                        ]);
                        $module->save();
                    } else {
                        $dirty = false;
                        if (empty($module->short_description)) {
                            $module->short_description = $modData['short_description'];
                            $dirty = true;
                        }
                        if (empty($module->learning_objectives) && ! empty($modData['learning_objectives'])) {
                            $module->learning_objectives = $modData['learning_objectives'];
                            $dirty = true;
                        }
                        if ($dirty) {
                            $module->save();
                        }
                    }

                    $nextLessonOrder = (int) $module->lessons()->max('sort_order');

                    foreach ($modData['lessons'] as $lessonIndex => $lessonData) {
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
                                'duration_minutes' => $lessonData['duration_minutes'] ?? 20,
                                'sort_order' => $nextLessonOrder,
                                'status' => $module->status,
                                'published_at' => $module->isPublished() ? ($module->published_at ?? now()) : null,
                            ]);
                            $lesson->save();
                        } elseif (empty($lesson->content)) {
                            $lesson->content = $lessonData['content'];
                            $lesson->short_description = $lesson->short_description ?: $lessonData['short_description'];
                            $lesson->save();
                        }
                    }
                }
            }
        });

        $this->call(TrainingChapterQuizSeeder::class);
    }
}
