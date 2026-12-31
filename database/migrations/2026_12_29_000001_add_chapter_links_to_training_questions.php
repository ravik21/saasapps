<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $this->addColumnIfMissing('training_quizzes', 'is_chapter_quiz', function (Blueprint $table) {
            $table->boolean('is_chapter_quiz')->default(false);
        });

        $this->addColumnIfMissing('training_questions', 'training_course_id', function (Blueprint $table) {
            $table->foreignId('training_course_id')->nullable();
        });
        $this->addColumnIfMissing('training_questions', 'training_lesson_id', function (Blueprint $table) {
            $table->foreignId('training_lesson_id')->nullable();
        });
        $this->addColumnIfMissing('training_questions', 'explanation', function (Blueprint $table) {
            $table->longText('explanation')->nullable()->after('question_text');
        });

        $this->addIndexIfMissing('training_quizzes', 'is_chapter_quiz');
        $this->addIndexIfMissing('training_questions', 'training_course_id');
        $this->addIndexIfMissing('training_questions', 'training_lesson_id');

        $this->addForeignKeyIfMissing(
            'training_questions',
            'training_course_id',
            'training_courses'
        );
        $this->addForeignKeyIfMissing(
            'training_questions',
            'training_lesson_id',
            'training_lessons'
        );

        DB::table('training_questions')
            ->select(['id', 'training_quiz_id'])
            ->orderBy('id')
            ->chunkById(100, function ($questions) {
                $quizzes = DB::table('training_quizzes')
                    ->whereIn('id', $questions->pluck('training_quiz_id'))
                    ->whereNotNull('training_lesson_id')
                    ->get(['id', 'training_course_id', 'training_lesson_id'])
                    ->keyBy('id');

                foreach ($questions as $question) {
                    $quiz = $quizzes->get($question->training_quiz_id);
                    if ($quiz) {
                        $questionQuery = DB::table('training_questions')
                            ->where('id', $question->id)
                            ->whereNull('training_course_id')
                            ->whereNull('training_lesson_id');

                        $questionQuery->update([
                            'training_course_id' => $quiz->training_course_id,
                            'training_lesson_id' => $quiz->training_lesson_id,
                        ]);
                    }
                }
            });
    }

    public function down(): void
    {
        // This migration may encounter objects created before it was recorded as applied.
        // Without ownership metadata, dropping them could remove pre-existing schema or data.
    }

    private function addColumnIfMissing(string $tableName, string $columnName, callable $definition): void
    {
        if (Schema::hasColumn($tableName, $columnName)) {
            return;
        }

        Schema::table($tableName, function (Blueprint $table) use ($definition) {
            $definition($table);
        });
    }

    private function addIndexIfMissing(string $tableName, string $columnName): void
    {
        $hasLeadingIndex = collect(Schema::getIndexes($tableName))
            ->contains(fn (array $index) => ($index['columns'][0] ?? null) === $columnName);

        if ($hasLeadingIndex) {
            return;
        }

        Schema::table($tableName, function (Blueprint $table) use ($tableName, $columnName) {
            $table->index($columnName, $tableName.'_'.$columnName.'_index');
        });
    }

    private function addForeignKeyIfMissing(string $tableName, string $columnName, string $referencedTable): void
    {
        foreach (Schema::getForeignKeys($tableName) as $foreignKey) {
            if (($foreignKey['columns'] ?? []) !== [$columnName]) {
                continue;
            }

            if (
                ($foreignKey['foreign_table'] ?? null) === $referencedTable
                && ($foreignKey['foreign_columns'] ?? []) === ['id']
            ) {
                return;
            }

            throw new RuntimeException(
                "The {$tableName}.{$columnName} foreign key already references an unexpected table."
            );
        }

        Schema::table($tableName, function (Blueprint $table) use ($tableName, $columnName, $referencedTable) {
            $table->foreign($columnName, $tableName.'_'.$columnName.'_foreign')
                ->references('id')
                ->on($referencedTable)
                ->cascadeOnDelete();
        });
    }
};
