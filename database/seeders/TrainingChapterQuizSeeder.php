<?php

namespace Database\Seeders;

use App\Models\TrainingLesson;
use App\Models\TrainingQuiz;
use App\Models\TrainingQuizAttempt;
use App\Services\TrainingChapterQuizService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use RuntimeException;

class TrainingChapterQuizSeeder extends Seeder
{
    public function run(): void
    {
        $service = app(TrainingChapterQuizService::class);
        $lessons = TrainingLesson::query()
            ->whereHas('module', fn ($query) => $query->whereHas('course'))
            ->with(['module.course'])
            ->orderBy('training_module_id')
            ->orderBy('sort_order')
            ->get();

        $questionBank = $service->loadQuestionBank();
        $seeded = 0;
        $skipped = 0;

        foreach ($lessons as $lesson) {
            $course = $lesson->module->course;
            $courseKey = $course->slug;
            $moduleKey = $lesson->module->slug;
            $lessonKey = $lesson->slug;
            $questionDefinitions = $questionBank[$courseKey][$moduleKey][$lessonKey] ?? [];
            $location = "{$courseKey}/{$moduleKey}/{$lessonKey}";

            if ($questionDefinitions === []) {
                $this->reportSkip($location, 'No authored questions are configured.');
                $skipped++;

                continue;
            }

            $invalidReason = $this->validateQuestionDefinitions($questionDefinitions, $lesson, $service);
            if ($invalidReason !== null) {
                $this->reportSkip($location, $invalidReason);
                $skipped++;

                continue;
            }

            $quizKey = 'chapter:'.$location;
            $quizSlug = Str::slug($moduleKey.'-'.$lessonKey.'-chapter-quiz');

            $result = DB::transaction(function () use ($course, $lesson, $questionDefinitions, $quizKey, $quizSlug, $location, $service): string {
                $existingByCourseAndSlug = TrainingQuiz::query()
                    ->where('training_course_id', $course->id)
                    ->where('slug', $quizSlug)
                    ->lockForUpdate()
                    ->first();

                if ($existingByCourseAndSlug !== null) {
                    if ($existingByCourseAndSlug->seeder_key !== $quizKey) {
                        return 'collision';
                    }

                    if (TrainingQuizAttempt::query()->where('training_quiz_id', $existingByCourseAndSlug->id)->exists()) {
                        return 'attempted';
                    }

                    $isEffectivelyPublished = $course->isPublished()
                        && $lesson->module->isPublished()
                        && $lesson->isPublished();

                    if (
                        $existingByCourseAndSlug->status === TrainingQuiz::STATUS_DRAFT
                        && $isEffectivelyPublished
                        && $service->hasValidQuestionSet($existingByCourseAndSlug)
                    ) {
                        $existingByCourseAndSlug->update([
                            'status' => TrainingQuiz::STATUS_PUBLISHED,
                            'published_at' => $lesson->published_at ?? now(),
                        ]);

                        return 'published';
                    }

                    return 'existing';
                }

                $existingByLesson = TrainingQuiz::query()
                    ->chapterBased()
                    ->where('training_lesson_id', $lesson->id)
                    ->lockForUpdate()
                    ->first();

                if ($existingByLesson !== null) {
                    return 'existing';
                }

                $now = now();
                $isEffectivelyPublished = $course->isPublished()
                    && $lesson->module->isPublished()
                    && $lesson->isPublished();

                $inserted = DB::table('training_quizzes')->insertOrIgnore([
                    'training_course_id' => $course->id,
                    'training_module_id' => $lesson->training_module_id,
                    'training_lesson_id' => $lesson->id,
                    'is_chapter_quiz' => true,
                    'title' => $lesson->title.' Quiz',
                    'slug' => $quizSlug,
                    'seeder_key' => $quizKey,
                    'description' => $lesson->short_description ?: 'Chapter knowledge check.',
                    'time_limit_minutes' => 0,
                    'total_marks' => 0,
                    'passing_marks' => 0,
                    'max_attempts' => 0,
                    'randomize_questions' => false,
                    'randomize_options' => false,
                    'show_results_after_submission' => true,
                    'show_correct_answers' => true,
                    'status' => $isEffectivelyPublished ? TrainingQuiz::STATUS_PUBLISHED : TrainingQuiz::STATUS_DRAFT,
                    'published_at' => $isEffectivelyPublished ? ($lesson->published_at ?? $now) : null,
                    'sort_order' => $lesson->sort_order,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);

                if ($inserted === 0) {
                    return 'existing';
                }

                $quiz = TrainingQuiz::query()
                    ->where('training_course_id', $course->id)
                    ->where('slug', $quizSlug)
                    ->lockForUpdate()
                    ->first();

                if ($quiz === null) {
                    throw new RuntimeException("Unable to create or retrieve chapter quiz {$location}.");
                }

                foreach ($questionDefinitions as $index => $definition) {
                    $questionNow = now();

                    DB::table('training_questions')->insertOrIgnore([
                        'training_quiz_id' => $quiz->id,
                        'training_course_id' => $course->id,
                        'training_lesson_id' => $lesson->id,
                        'seeder_key' => $definition['key'],
                        'question_type' => 'single_choice',
                        'topic' => $lesson->title,
                        'question_text' => $definition['question'],
                        'explanation' => $definition['explanation'],
                        'source_excerpt' => trim($definition['evidence']),
                        'marks' => 1,
                        'partial_marks' => false,
                        'sort_order' => $index + 1,
                        'created_at' => $questionNow,
                        'updated_at' => $questionNow,
                    ]);

                    $question = $quiz->questions()
                        ->where('seeder_key', $definition['key'])
                        ->lockForUpdate()
                        ->first();

                    if ($question === null) {
                        throw new RuntimeException("Unable to create or retrieve question {$definition['key']} for {$location}.");
                    }

                    $optionSortOrder = 0;
                    foreach ($definition['options'] as $optionIndex => $optionText) {
                        $optionSortOrder++;
                        $optionKey = (string) $optionIndex;
                        $optionNow = now();

                        DB::table('training_question_options')->insertOrIgnore([
                            'training_question_id' => $question->id,
                            'seeder_key' => $optionKey,
                            'option_text' => $optionText,
                            'is_correct' => $optionKey === $definition['correct'],
                            'sort_order' => $optionSortOrder,
                            'created_at' => $optionNow,
                            'updated_at' => $optionNow,
                        ]);
                    }
                }

                $quiz->recalculateTotalMarks();
                $quiz->update(['passing_marks' => (int) ceil(count($questionDefinitions) / 2)]);

                return 'seeded';
            });

            if ($result === 'attempted') {
                $this->reportSkip($location, 'The chapter quiz has attempts; its quiz, questions, options, and history were left unchanged.');
                $skipped++;
            } elseif ($result === 'collision') {
                $this->reportSkip($location, 'A quiz already uses the generated course/slug identity but is not owned by this seeder; it was left unchanged.');
                $skipped++;
            } elseif ($result === 'existing') {
                $this->reportSkip($location, 'The chapter quiz already exists; it was left untouched to preserve existing records.');
                $skipped++;
            } elseif ($result === 'published') {
                $this->reportInfo("Published draft chapter quiz [{$location}] because its course, module, and lesson are published.");
                $seeded++;
            } else {
                $seeded++;
            }
        }

        $this->reportInfo("Chapter quiz seeder finished: {$seeded} quiz(zes) processed; {$skipped} chapter(s) skipped.");
    }

    /**
     * @param  array<int, array<string, mixed>>  $definitions
     */
    private function validateQuestionDefinitions(array $definitions, TrainingLesson $lesson, TrainingChapterQuizService $service): ?string
    {
        $minQuestions = $service->minQuestions();
        $maxQuestions = $service->maxQuestions();
        $requiredOptions = $service->requiredOptions();
        $minExplanationLength = $service->minExplanationLength();
        $minEvidenceLength = $service->minEvidenceLength();
        $count = count($definitions);

        if ($count < $minQuestions || $count > $maxQuestions) {
            return "A chapter quiz must contain between {$minQuestions} and {$maxQuestions} authored MCQs.";
        }

        $keys = [];

        foreach ($definitions as $definition) {
            if (
                ! is_array($definition)
                || ! is_string($definition['key'] ?? null)
                || ! preg_match('/^[a-z0-9][a-z0-9-]*$/', $definition['key'])
                || ! is_string($definition['question'] ?? null)
                || trim($definition['question']) === ''
                || ! is_array($definition['options'] ?? null)
                || count($definition['options']) !== $requiredOptions
                || ! is_string($definition['correct'] ?? null)
                || ! array_key_exists($definition['correct'], $definition['options'])
                || ! is_string($definition['explanation'] ?? null)
                || mb_strlen(trim($definition['explanation'])) < $minExplanationLength
                || ! is_string($definition['evidence'] ?? null)
                || mb_strlen(trim($definition['evidence'])) < $minEvidenceLength
            ) {
                return "An authored question is incomplete or does not have exactly {$requiredOptions} options and one keyed correct answer.";
            }

            if (isset($keys[$definition['key']])) {
                return "Duplicate authored question identity {$definition['key']}.";
            }
            $keys[$definition['key']] = true;

            $normalizedOptions = [];
            foreach ($definition['options'] as $optionKey => $optionText) {
                if (! is_string($optionKey) || ! is_string($optionText) || trim($optionText) === '') {
                    return "Question {$definition['key']} contains an invalid option.";
                }

                $normalizedOptions[] = Str::lower(trim($optionText));
            }

            if (count(array_unique($normalizedOptions)) !== $requiredOptions) {
                return "Question {$definition['key']} must have {$requiredOptions} distinct options.";
            }

            if (! $service->evidenceMatchesLesson($lesson, $definition['evidence'])) {
                return "Question {$definition['key']} is not grounded in this lesson's prose content or short description.";
            }
        }

        return null;
    }

    private function reportSkip(string $location, string $reason): void
    {
        $message = "Skipped chapter quiz [{$location}]: {$reason}";
        Log::warning($message);
        $this->command?->warn($message);
    }

    private function reportInfo(string $message): void
    {
        Log::info($message);
        $this->command?->info($message);
    }
}
