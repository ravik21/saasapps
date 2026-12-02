<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('training_quizzes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('training_course_id')->constrained('training_courses')->cascadeOnDelete();
            $table->foreignId('training_module_id')->nullable()->constrained('training_modules')->cascadeOnDelete();
            $table->foreignId('training_lesson_id')->nullable()->constrained('training_lessons')->cascadeOnDelete();
            $table->string('title');
            $table->string('slug');
            $table->longText('description')->nullable();
            $table->unsignedInteger('time_limit_minutes')->default(30);
            $table->unsignedInteger('total_marks')->default(0);
            $table->unsignedInteger('passing_marks')->default(0);
            $table->unsignedInteger('max_attempts')->default(1);
            $table->boolean('randomize_questions')->default(false);
            $table->boolean('randomize_options')->default(false);
            $table->boolean('show_results_after_submission')->default(true);
            $table->boolean('show_correct_answers')->default(false);
            $table->string('status')->default('draft')->index();
            $table->timestamp('published_at')->nullable();
            $table->unsignedInteger('sort_order')->default(0)->index();
            $table->timestamps();

            $table->unique(['training_course_id', 'slug'], 'uniq_quiz_course_slug');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('training_quizzes');
    }
};
