<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('training_quiz_answers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('training_quiz_attempt_id')->constrained('training_quiz_attempts')->cascadeOnDelete();
            $table->foreignId('training_question_id')->constrained('training_questions')->cascadeOnDelete();
            $table->json('selected_option_ids')->nullable();
            $table->boolean('boolean_answer')->nullable();
            $table->longText('text_answer')->nullable();
            $table->longText('code_answer')->nullable();
            $table->string('code_language')->nullable();
            $table->boolean('is_correct')->nullable();
            $table->decimal('marks_awarded', 8, 2)->nullable();
            $table->boolean('needs_manual_review')->default(false);
            $table->text('reviewer_feedback')->nullable();
            $table->timestamps();

            $table->unique(['training_quiz_attempt_id', 'training_question_id'], 'uniq_attempt_question_answer');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('training_quiz_answers');
    }
};
