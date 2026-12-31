<?php

return [
    /**
     * Build normalized, deterministically shuffled 3-option MCQ definitions.
     *
     * Each row: [key, question, [optA, optB, optC], correctIndex(0..2), explanation, evidence]
     *
     * @param  array<int, array{0: string, 1: string, 2: array<int, string>, 3: int, 4: string, 5: string}>  $rows
     * @return array<int, array<string, mixed>>
     */
    'build' => static function (array $rows): array {
        $letters = ['a', 'b', 'c'];

        return array_map(static function (array $row) use ($letters): array {
            [$key, $question, $options, $correctIndex, $explanation, $evidence] = $row;

            $correctText = $options[$correctIndex];
            $distractors = array_values(array_filter(
                $options,
                static fn (string $opt, int $idx): bool => $idx !== $correctIndex,
                ARRAY_FILTER_USE_BOTH
            ));

            $targetIndex = abs(crc32($key)) % count($letters);
            array_splice($distractors, $targetIndex, 0, [$correctText]);

            return [
                'key' => $key,
                'question' => $question,
                'options' => array_combine($letters, $distractors),
                'correct' => $letters[$targetIndex],
                'explanation' => $explanation,
                'evidence' => $evidence,
            ];
        }, $rows);
    },
];
