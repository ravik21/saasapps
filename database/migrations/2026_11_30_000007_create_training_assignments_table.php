<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('training_assignments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('training_course_id')->constrained('training_courses')->cascadeOnDelete();
            $table->foreignId('training_module_id')->nullable()->constrained('training_modules')->cascadeOnDelete();
            $table->foreignId('training_lesson_id')->nullable()->constrained('training_lessons')->cascadeOnDelete();
            $table->string('title');
            $table->string('slug');
            $table->text('short_description')->nullable();
            $table->longText('instructions')->nullable();
            $table->string('assignment_type')->default('practical_task');
            $table->unsignedInteger('max_marks')->default(100);
            $table->unsignedInteger('passing_marks')->default(50);
            $table->timestamp('due_date')->nullable();
            $table->unsignedInteger('estimated_minutes')->default(0);
            $table->string('difficulty')->default('Beginner');
            $table->string('attachment_path')->nullable();
            $table->json('accepted_submission_types')->nullable();
            $table->unsignedInteger('max_upload_size_kb')->default(5120);
            $table->unsignedInteger('max_attempts')->default(1);
            $table->boolean('allow_resubmission')->default(false);
            $table->boolean('allow_late_submission')->default(false);
            $table->string('status')->default('draft')->index();
            $table->timestamp('published_at')->nullable();
            $table->unsignedInteger('sort_order')->default(0)->index();
            $table->timestamps();

            $table->unique(['training_course_id', 'slug'], 'uniq_assignment_course_slug');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('training_assignments');
    }
};
