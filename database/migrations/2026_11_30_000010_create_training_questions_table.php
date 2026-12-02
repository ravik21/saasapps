<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('training_questions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('training_quiz_id')->constrained('training_quizzes')->cascadeOnDelete();
            $table->string('question_type')->index();
            $table->string('topic')->nullable()->index();
            $table->longText('question_text');
            $table->string('code_language')->nullable();
            $table->longText('starter_code')->nullable();
            $table->longText('evaluation_guidance')->nullable();
            $table->boolean('true_false_answer')->nullable();
            $table->unsignedInteger('marks')->default(1);
            $table->boolean('partial_marks')->default(false);
            $table->unsignedInteger('sort_order')->default(0)->index();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('training_questions');
    }
};
