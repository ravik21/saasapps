<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('training_assignment_submissions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('training_assignment_id')->constrained('training_assignments')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->unsignedInteger('attempt_number')->default(1);
            $table->string('submission_type')->default('text');
            $table->longText('text_response')->nullable();
            $table->longText('code_submission')->nullable();
            $table->string('code_language')->nullable();
            $table->string('file_path')->nullable();
            $table->string('original_filename')->nullable();
            $table->string('status')->default('submitted')->index();
            $table->boolean('is_late')->default(false);
            $table->timestamp('submitted_at')->nullable()->index();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->decimal('marks_awarded', 8, 2)->nullable();
            $table->longText('feedback')->nullable();
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamps();

            $table->unique(['training_assignment_id', 'user_id', 'attempt_number'], 'uniq_assignment_user_attempt');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('training_assignment_submissions');
    }
};
