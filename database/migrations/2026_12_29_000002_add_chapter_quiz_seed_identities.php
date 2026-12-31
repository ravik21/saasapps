<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $this->addColumnIfMissing('training_quizzes', 'seeder_key');
        $this->addColumnIfMissing('training_questions', 'seeder_key');
        $this->addColumnIfMissing('training_question_options', 'seeder_key');

        $this->addUniqueIndexIfMissing('training_quizzes', ['seeder_key'], 'training_quizzes_seeder_key_unique');
        $this->addUniqueIndexIfMissing(
            'training_questions',
            ['training_quiz_id', 'seeder_key'],
            'training_questions_quiz_seeder_key_unique'
        );
        $this->addUniqueIndexIfMissing(
            'training_question_options',
            ['training_question_id', 'seeder_key'],
            'training_question_options_question_seeder_key_unique'
        );
    }

    public function down(): void
    {
        // Seed identities may already be populated; removing them could lose ownership and uniqueness guarantees.
    }

    private function addColumnIfMissing(string $tableName, string $columnName): void
    {
        if (Schema::hasColumn($tableName, $columnName)) {
            return;
        }

        Schema::table($tableName, function (Blueprint $table) use ($columnName) {
            $table->string($columnName, 180)->nullable();
        });
    }

    /**
     * @param  array<int, string>  $columns
     */
    private function addUniqueIndexIfMissing(string $tableName, array $columns, string $indexName): void
    {
        $indexes = Schema::getIndexes($tableName);
        $matchingIndex = collect($indexes)->first(
            fn (array $index) => ($index['columns'] ?? []) === $columns && ($index['unique'] ?? false)
        );

        if ($matchingIndex !== null) {
            return;
        }

        if (collect($indexes)->contains(fn (array $index) => ($index['name'] ?? null) === $indexName)) {
            throw new RuntimeException("Index {$indexName} already exists with a different definition.");
        }

        if ($this->hasDuplicateSeedIdentities($tableName, $columns)) {
            throw new RuntimeException(
                "Cannot add unique index {$indexName}: existing non-null seeder identities are duplicated."
            );
        }

        Schema::table($tableName, function (Blueprint $table) use ($columns, $indexName) {
            $table->unique($columns, $indexName);
        });
    }

    /**
     * @param  array<int, string>  $columns
     */
    private function hasDuplicateSeedIdentities(string $tableName, array $columns): bool
    {
        $seedColumn = 'seeder_key';

        return DB::table($tableName)
            ->whereNotNull($seedColumn)
            ->select($columns)
            ->groupBy($columns)
            ->havingRaw('COUNT(*) > 1')
            ->exists();
    }
};
