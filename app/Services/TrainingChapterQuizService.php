<?php

namespace App\Services;

use App\Models\TrainingLesson;
use App\Models\TrainingQuestion;
use App\Models\TrainingQuiz;
use Illuminate\Support\Str;

class TrainingChapterQuizService
{
    public function minQuestions(): int
    {
        return (int) config('training_quiz_rules.min_questions_per_chapter', 5);
    }

    public function maxQuestions(): int
    {
        return (int) config('training_quiz_rules.max_questions_per_chapter', 8);
    }

    public function requiredOptions(): int
    {
        return (int) config('training_quiz_rules.required_option_count', 3);
    }

    public function minExplanationLength(): int
    {
        return (int) config('training_quiz_rules.min_explanation_length', 30);
    }

    public function minEvidenceLength(): int
    {
        return (int) config('training_quiz_rules.min_evidence_length', 12);
    }

    /**
     * Load authored chapter quiz definitions by merging legacy config bank
     * with auto-discovered per-course files in database/seeders/data/quizzes/.
     *
     * @return array<string, array<string, array<string, array<int, array<string, mixed>>>>>
     */
    public function loadQuestionBank(): array
    {
        $bank = config('training_chapter_quizzes.questions', []);
        $directory = database_path('seeders/data/quizzes');

        if (! is_dir($directory)) {
            return $bank;
        }

        $files = glob($directory.'/*.php') ?: [];
        sort($files);

        foreach ($files as $file) {
            if (str_starts_with(basename($file), '_')) {
                continue;
            }

            $data = require $file;
            if (! is_array($data) || ! is_string($data['course'] ?? null) || ! is_array($data['modules'] ?? null)) {
                continue;
            }

            $courseSlug = $data['course'];
            foreach ($data['modules'] as $moduleSlug => $chapters) {
                if (! is_array($chapters)) {
                    continue;
                }

                foreach ($chapters as $lessonSlug => $questions) {
                    if (is_array($questions)) {
                        $bank[$courseSlug][$moduleSlug][$lessonSlug] = $questions;
                    }
                }
            }
        }

        return $bank;
    }

    public function hasAttempts(TrainingQuiz $quiz): bool
    {
        return $quiz->relationLoaded('attempts')
            ? $quiz->attempts->isNotEmpty()
            : $quiz->attempts()->exists();
    }

    public function hasValidQuestionSet(TrainingQuiz $quiz, bool $checkEvidence = true): bool
    {
        $quiz->loadMissing([
            'course',
            'module',
            'lesson.module',
            'questions.options',
        ]);

        $course = $quiz->course;
        $module = $quiz->module;
        $lesson = $quiz->lesson;
        $questionCount = $quiz->questions->count();
        $minQuestions = $this->minQuestions();
        $maxQuestions = $this->maxQuestions();
        $requiredOptions = $this->requiredOptions();
        $minExplanationLength = $this->minExplanationLength();

        if (
            ! $quiz->is_chapter_quiz
            || $course === null
            || $module === null
            || $lesson === null
            || (int) $module->training_course_id !== (int) $course->id
            || (int) $lesson->training_module_id !== (int) $module->id
            || (int) $quiz->training_module_id !== (int) $module->id
            || (int) $quiz->training_lesson_id !== (int) $lesson->id
            || $lesson->module === null
            || (int) $lesson->module->training_course_id !== (int) $course->id
            || $questionCount < $minQuestions
            || $questionCount > $maxQuestions
        ) {
            return false;
        }

        $seenQuestions = [];

        foreach ($quiz->questions as $question) {
            $normalizedText = mb_strtolower(trim((string) $question->question_text));
            $options = $question->options->map(fn ($option) => trim((string) $option->option_text));
            $normalizedOptions = $options->map(fn (string $option) => mb_strtolower($option))->unique();
            $evidence = $this->evidenceForQuestion($quiz, $question);

            if (
                $question->question_type !== 'single_choice'
                || (int) $question->training_course_id !== (int) $course->id
                || (int) $question->training_lesson_id !== (int) $lesson->id
                || $normalizedText === ''
                || isset($seenQuestions[$normalizedText])
                || trim((string) $question->explanation) === ''
                || mb_strlen(trim((string) $question->explanation)) < $minExplanationLength
                || $options->count() !== $requiredOptions
                || $normalizedOptions->count() !== $requiredOptions
                || $question->options->where('is_correct', true)->count() !== 1
                || ($checkEvidence && ($evidence === null || ! $this->evidenceMatchesLesson($lesson, $evidence)))
            ) {
                return false;
            }

            $seenQuestions[$normalizedText] = true;
        }

        return true;
    }

    public function isAvailable(TrainingQuiz $quiz): bool
    {
        $quiz->loadMissing(['course', 'module', 'lesson.module']);

        return $quiz->isPublished()
            && $quiz->course?->isPublished()
            && $quiz->module?->isPublished()
            && $quiz->lesson?->isPublished()
            && $this->hasValidQuestionSet($quiz, ! $this->hasAttempts($quiz));
    }

    public function evidenceMatchesLesson(TrainingLesson $lesson, string $evidence): bool
    {
        $evidence = trim($evidence);
        if ($evidence === '') {
            return false;
        }

        $content = collect($lesson->content ?? [])
            ->flatMap(function (array $block): array {
                $type = $block['type'] ?? null;

                if (in_array($type, ['paragraph', 'quote', 'heading'], true)) {
                    return isset($block['text']) ? [(string) $block['text']] : [];
                }

                if (in_array($type, ['bullet_list', 'numbered_list'], true)) {
                    return array_map('strval', $block['items'] ?? []);
                }

                return [];
            })
            ->push((string) $lesson->short_description)
            ->implode("\n");

        return Str::contains(Str::lower($content), Str::lower($evidence));
    }

    public function evidenceForQuestion(TrainingQuiz $quiz, TrainingQuestion $question): ?string
    {
        $adminEvidence = trim((string) $question->source_excerpt);
        if ($adminEvidence !== '') {
            return $adminEvidence;
        }

        if (! $question->seeder_key || ! $quiz->course || ! $quiz->module || ! $quiz->lesson) {
            return null;
        }

        $definitions = $this->loadQuestionBank()[
            $quiz->course->slug
        ][$quiz->module->slug][$quiz->lesson->slug] ?? [];

        foreach ($definitions as $definition) {
            if (($definition['key'] ?? null) === $question->seeder_key) {
                return $definition['evidence'] ?? null;
            }
        }

        return null;
    }
}
