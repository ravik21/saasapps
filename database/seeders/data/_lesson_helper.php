<?php

if (! function_exists('trainingLesson')) {
    /**
     * Build a complete, structured lesson array using the TrainingLesson JSON block format.
     *
     * @param  array<int, string>  $objectives
     * @param  array<int, string>  $steps
     * @param  array<int, string>  $mistakes
     * @param  array<int, string>  $exercise
     */
    function trainingLesson(
        string $title,
        string $slug,
        int $durationMinutes,
        string $shortDescription,
        array $objectives,
        string $explanation,
        array $steps,
        string $language,
        string $code,
        string $expectedOutput,
        string $realWorldUseCase,
        array $mistakes,
        array $exercise,
        string $summary,
        string $lessonType = 'article'
    ): array {
        $blocks = [
            ['type' => 'heading', 'text' => 'Learning Objectives'],
            ['type' => 'bullet_list', 'items' => $objectives],
            ['type' => 'heading', 'text' => 'Concept Explanation'],
            ['type' => 'paragraph', 'text' => $explanation],
            ['type' => 'heading', 'text' => 'Step-by-Step Implementation'],
            ['type' => 'numbered_list', 'items' => $steps],
            ['type' => 'code', 'language' => $language, 'code' => $code],
        ];

        if (trim($expectedOutput) !== '') {
            $blocks[] = ['type' => 'heading', 'text' => 'Expected Output'];
            $blocks[] = ['type' => 'code', 'language' => 'bash', 'code' => $expectedOutput];
        }

        $blocks[] = ['type' => 'heading', 'text' => 'Real-World Use Case'];
        $blocks[] = ['type' => 'paragraph', 'text' => $realWorldUseCase];
        $blocks[] = ['type' => 'heading', 'text' => 'Common Mistakes & Solutions'];
        $blocks[] = ['type' => 'bullet_list', 'items' => $mistakes];
        $blocks[] = ['type' => 'heading', 'text' => 'Hands-On Exercise'];
        $blocks[] = ['type' => 'numbered_list', 'items' => $exercise];
        $blocks[] = ['type' => 'quote', 'text' => 'Summary & Key Takeaways: ' . $summary];

        return [
            'title' => $title,
            'slug' => $slug,
            'lesson_type' => $lessonType,
            'duration_minutes' => $durationMinutes,
            'short_description' => $shortDescription,
            'content' => $blocks,
        ];
    }
}
