<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('training_questions', 'source_excerpt')) {
            Schema::table('training_questions', function (Blueprint $table) {
                $table->text('source_excerpt')->nullable();
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('training_questions', 'source_excerpt')) {
            Schema::table('training_questions', function (Blueprint $table) {
                $table->dropColumn('source_excerpt');
            });
        }
    }
};
