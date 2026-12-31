<?php

namespace Tests\Feature;

use App\Models\TrainingCourse;
use App\Models\TrainingLesson;
use App\Models\TrainingModule;
use App\Models\TrainingQuestion;
use App\Models\TrainingQuiz;
use App\Models\TrainingQuizAnswer;
use App\Models\TrainingQuizAttempt;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class AdminTrainingQuizManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_chapter_inventory_detects_chapters_and_creates_only_one_draft(): void
    {
        $admin = $this->createAdmin();
        [$course, $module, $lesson] = $this->createChapterScope('future-course', 'Future Course');
        $this->actingAs($admin);

        $this->get(route('admin.training.quizzes.index'))
            ->assertOk()
            ->assertSee($course->title)
            ->assertSee('0 quizzes')
            ->assertSee(route('admin.training.quizzes.course', $course), false);

        $this->get(route('admin.training.quizzes.course', $course))
            ->assertOk()
            ->assertSee($lesson->title)
            ->assertSee('Unavailable')
            ->assertSee('Create Draft');

        $route = route('admin.training.quizzes.chapters.store', [$course, $module, $lesson]);
        $response = $this->post($route)->assertRedirect();
        $quiz = TrainingQuiz::query()->where('training_lesson_id', $lesson->id)->firstOrFail();

        $response->assertRedirect(route('admin.training.quizzes.show', $quiz));
        $this->assertTrue($quiz->is_chapter_quiz);
        $this->assertSame(TrainingQuiz::STATUS_DRAFT, $quiz->status);
        $this->assertNull($quiz->seeder_key);
        $this->assertSame($course->id, $quiz->training_course_id);
        $this->assertSame($module->id, $quiz->training_module_id);
        $this->assertSame($lesson->id, $quiz->training_lesson_id);

        $this->post($route)->assertRedirect(route('admin.training.quizzes.show', $quiz));
        $this->assertSame(1, TrainingQuiz::query()->where('training_lesson_id', $lesson->id)->count());

        $this->get(route('admin.training.quizzes.index'))
            ->assertOk()
            ->assertSee($course->title)
            ->assertSee('1 quiz')
            ->assertSee('0 published')
            ->assertSee('1 draft');

        $this->get(route('admin.training.quizzes.course', $course))
            ->assertOk()
            ->assertSee('Draft');
    }

    public function test_admin_chapter_quiz_requires_five_grounded_mcqs_and_can_be_edited_previewed_and_unpublished(): void
    {
        $admin = $this->createAdmin();
        [$course, $module, $lesson] = $this->createChapterScope('content-course', 'Content Course');
        $this->actingAs($admin);
        $this->post(route('admin.training.quizzes.chapters.store', [$course, $module, $lesson]));
        $quiz = TrainingQuiz::query()->where('training_lesson_id', $lesson->id)->firstOrFail();

        $this->patch(route('admin.training.quizzes.toggle-publish', $quiz))
            ->assertSessionHasErrors('status');
        $this->assertSame(TrainingQuiz::STATUS_DRAFT, $quiz->fresh()->status);

        $this->post(route('admin.training.quizzes.questions.store', $quiz), [
            'question_type' => 'single_choice',
            'question_text' => 'This evidence belongs to another chapter.',
            'explanation' => 'This answer explanation is long enough to satisfy the field rule.',
            'source_excerpt' => 'A phrase from a different chapter that is not present here.',
            'marks' => 1,
            'correct_option' => '0',
            'options' => [
                ['key' => '0', 'option_text' => 'First distinct option'],
                ['key' => '1', 'option_text' => 'Second distinct option'],
                ['key' => '2', 'option_text' => 'Third distinct option'],
            ],
        ])->assertSessionHasErrors('source_excerpt');

        $this->post(route('admin.training.quizzes.questions.store', $quiz), [
            'question_type' => 'single_choice',
            'question_text' => 'This question has only two options.',
            'explanation' => 'This answer explanation is long enough to satisfy the field rule.',
            'source_excerpt' => 'The chapter explains immutable state and array updates for course progress.',
            'marks' => 1,
            'correct_option' => '0',
            'options' => [
                ['key' => '0', 'option_text' => 'First distinct option'],
                ['key' => '1', 'option_text' => 'Second distinct option'],
            ],
        ])->assertSessionHasErrors('options');

        $questions = [
            'Which state update does the chapter describe?',
            'What does the chapter say an immutable update returns?',
            'Which data structure is used for the chapter state?',
            'What does the chapter use to notify subscribers?',
            'Which operation changes task completion in the example?',
        ];
        foreach ($questions as $questionText) {
            $this->post(route('admin.training.quizzes.questions.store', $quiz), [
                'question_type' => 'single_choice',
                'question_text' => $questionText,
                'explanation' => 'The lesson explains this behavior as part of the chapter state update pattern.',
                'source_excerpt' => 'The chapter explains immutable state and array updates for course progress.',
                'marks' => 1,
                'correct_option' => '1',
                'options' => [
                    ['key' => '0', 'option_text' => 'The chapter-based immutable state behavior.'],
                    ['key' => '1', 'option_text' => 'An unrelated database migration operation.'],
                    ['key' => '2', 'option_text' => 'A browser storage setting from another lesson.'],
                ],
            ])->assertRedirect();
        }

        $maxQuestions = (int) config('training_quiz_rules.max_questions_per_chapter', 8);
        for ($i = 6; $i <= $maxQuestions; $i++) {
            $this->post(route('admin.training.quizzes.questions.store', $quiz), [
                'question_type' => 'single_choice',
                'question_text' => "Additional grounded chapter question {$i}?",
                'explanation' => 'This additional explanation satisfies the minimum grounded chapter rule.',
                'source_excerpt' => 'The chapter explains immutable state and array updates for course progress.',
                'marks' => 1,
                'correct_option' => '0',
                'options' => [
                    ['key' => '0', 'option_text' => 'First option'],
                    ['key' => '1', 'option_text' => 'Second option'],
                    ['key' => '2', 'option_text' => 'Third option'],
                ],
            ])->assertRedirect();
        }
        $this->assertSame($maxQuestions, $quiz->questions()->count());

        $this->post(route('admin.training.quizzes.questions.store', $quiz), [
            'question_type' => 'single_choice',
            'question_text' => 'A question beyond the maximum must not be added.',
            'explanation' => 'This question should be rejected because the chapter quiz is already full.',
            'source_excerpt' => 'The chapter explains immutable state and array updates for course progress.',
            'marks' => 1,
            'correct_option' => '0',
            'options' => [
                ['key' => '0', 'option_text' => 'First option'],
                ['key' => '1', 'option_text' => 'Second option'],
                ['key' => '2', 'option_text' => 'Third option'],
            ],
        ])->assertSessionHasErrors('question_text');
        $this->assertSame($maxQuestions, $quiz->questions()->count());

        $question = $quiz->questions()->firstOrFail();
        $this->put(route('admin.training.quizzes.questions.update', [$quiz, $question]), [
            'question_type' => 'single_choice',
            'question_text' => 'Which chapter-specific state update is described?',
            'explanation' => 'The lesson explains this behavior as part of the chapter state update pattern.',
            'source_excerpt' => 'The chapter explains immutable state and array updates for course progress.',
            'marks' => 1,
            'correct_option' => '1',
            'options' => [
                ['key' => '0', 'option_text' => 'The chapter-based immutable state behavior.'],
                ['key' => '1', 'option_text' => 'An unrelated database migration operation.'],
                ['key' => '2', 'option_text' => 'A browser storage setting from another lesson.'],
            ],
        ])->assertRedirect();

        $this->get(route('admin.training.quizzes.preview', $quiz))
            ->assertOk()
            ->assertSee('Which chapter-specific state update is described?')
            ->assertSee('The lesson explains this behavior as part of the chapter state update pattern.')
            ->assertSee('The chapter explains immutable state and array updates for course progress.');

        $this->patch(route('admin.training.quizzes.toggle-publish', $quiz))->assertRedirect();
        $this->assertTrue($quiz->fresh()->isPublished());
        $this->get(route('admin.training.quizzes.index'))
            ->assertOk()
            ->assertSee('1 published');
        $this->get(route('admin.training.quizzes.course', $course))
            ->assertOk()
            ->assertSee('Available');

        $this->patch(route('admin.training.quizzes.toggle-publish', $quiz))->assertRedirect();
        $this->assertSame(TrainingQuiz::STATUS_DRAFT, $quiz->fresh()->status);
    }

    public function test_admin_can_create_manage_preview_and_publish_a_quiz(): void
    {
        $admin = $this->createAdmin();
        $course = $this->createCourse();
        $this->actingAs($admin);

        $this->get(route('admin.training.quizzes.index'))
            ->assertOk()
            ->assertSee('Quizzes');
        $this->get(route('admin.training.quizzes.create', ['course' => $course->id]))
            ->assertOk()
            ->assertSee($course->title);

        $this->post(route('admin.training.quizzes.store'), [
            'training_course_id' => $course->id,
            'title' => 'Admin managed assessment',
            'slug' => 'admin-managed-assessment',
            'time_limit_minutes' => 0,
            'passing_marks' => 1,
            'max_attempts' => 0,
            'status' => TrainingQuiz::STATUS_DRAFT,
            'sort_order' => 1,
        ])->assertRedirect();

        $quiz = TrainingQuiz::query()->where('slug', 'admin-managed-assessment')->firstOrFail();
        $this->assertFalse($quiz->is_chapter_quiz);
        $this->get(route('admin.training.quizzes.show', $quiz))->assertOk();

        $this->post(route('admin.training.quizzes.questions.store', $quiz), [
            'question_type' => 'single_choice',
            'question_text' => 'Which value is returned?',
            'marks' => 1,
            'correct_option' => '1',
            'options' => [
                ['key' => '0', 'option_text' => 'First'],
                ['key' => '1', 'option_text' => 'Second'],
                ['key' => '2', 'option_text' => 'Third'],
            ],
        ])->assertRedirect();

        $question = $quiz->questions()->firstOrFail();
        $this->assertSame(1, $question->options()->where('is_correct', true)->count());
        $this->assertSame(3, $question->options()->count());

        $this->put(route('admin.training.quizzes.questions.update', [$quiz, $question]), [
            'question_type' => 'single_choice',
            'question_text' => 'Which value is correct?',
            'marks' => 2,
            'correct_option' => '0',
            'options' => [
                ['key' => '0', 'option_text' => 'Updated first'],
                ['key' => '1', 'option_text' => 'Updated second'],
                ['key' => '2', 'option_text' => 'Updated third'],
            ],
        ])->assertRedirect();

        $this->assertSame('Which value is correct?', $question->fresh()->question_text);
        $this->assertSame(2, $quiz->fresh()->total_marks);
        $this->assertSame(1, $question->options()->where('is_correct', true)->count());

        $this->post(route('admin.training.quizzes.questions.store', $quiz), [
            'question_type' => 'true_false',
            'question_text' => 'Is this statement true?',
            'marks' => 1,
            'true_false_answer' => '1',
        ])->assertRedirect();
        $secondQuestion = $quiz->questions()->latest('id')->firstOrFail();

        $this->post(route('admin.training.quizzes.questions.reorder', $quiz), [
            'order' => [$secondQuestion->id, $question->id],
        ])->assertRedirect();
        $this->assertSame($secondQuestion->id, $quiz->questions()->first()->id);

        $this->get(route('admin.training.quizzes.preview', $quiz))
            ->assertOk()
            ->assertSee('Which value is correct?');

        $this->patch(route('admin.training.quizzes.toggle-publish', $quiz))->assertRedirect();
        $this->assertTrue($quiz->fresh()->isPublished());

        $this->delete(route('admin.training.quizzes.questions.destroy', [$quiz, $secondQuestion]))->assertRedirect();
        $this->assertDatabaseMissing('training_questions', ['id' => $secondQuestion->id]);
    }

    public function test_admin_can_review_and_grade_attempts_and_reports_link_to_them(): void
    {
        $admin = $this->createAdmin();
        $course = $this->createCourse();
        $quiz = TrainingQuiz::create([
            'training_course_id' => $course->id,
            'title' => 'Reviewable chapter quiz',
            'slug' => 'reviewable-chapter-quiz',
            'is_chapter_quiz' => true,
            'status' => TrainingQuiz::STATUS_PUBLISHED,
            'total_marks' => 2,
            'passing_marks' => 1,
            'max_attempts' => 0,
        ]);
        $question = TrainingQuestion::create([
            'training_quiz_id' => $quiz->id,
            'question_type' => 'short_answer',
            'question_text' => 'Explain the result.',
            'marks' => 2,
            'sort_order' => 1,
        ]);
        $trainee = User::factory()->create();
        $attempt = TrainingQuizAttempt::create([
            'training_quiz_id' => $quiz->id,
            'user_id' => $trainee->id,
            'attempt_number' => 1,
            'question_order' => [$question->id],
            'started_at' => now(),
            'submitted_at' => now(),
            'status' => TrainingQuizAttempt::STATUS_PENDING_REVIEW,
            'score' => 0,
            'total_marks' => 2,
            'percentage' => 0,
            'is_passed' => false,
        ]);
        TrainingQuizAnswer::create([
            'training_quiz_attempt_id' => $attempt->id,
            'training_question_id' => $question->id,
            'text_answer' => 'The explanation from the trainee.',
            'needs_manual_review' => true,
        ]);
        $this->actingAs($admin);

        $this->get(route('admin.training.quizzes.show', $quiz))
            ->assertOk()
            ->assertSee('Evaluate')
            ->assertSee(route('admin.training.quiz-attempts.show', $attempt), false);
        $this->get(route('admin.training.quiz-attempts.show', $attempt))
            ->assertOk()
            ->assertSee('The explanation from the trainee.');
        $this->get(route('admin.training.reports'))
            ->assertOk()
            ->assertSee(route('admin.training.quiz-attempts.show', $attempt), false);

        $this->post(route('admin.training.quiz-attempts.evaluate', $attempt), [
            'marks' => [$question->id => 2],
            'reviewer_feedback' => [$question->id => 'Good explanation.'],
            'feedback' => 'Reviewed.',
        ])->assertRedirect(route('admin.training.quiz-attempts.show', $attempt));

        $this->assertSame(2.0, $attempt->fresh()->score);
        $this->assertSame(100.0, $attempt->fresh()->percentage);
        $this->assertTrue($attempt->fresh()->is_passed);
        $this->assertSame('Good explanation.', $attempt->answers()->firstOrFail()->reviewer_feedback);
    }

    public function test_attempted_quizzes_cannot_be_changed_or_deleted_from_admin_builder(): void
    {
        $admin = $this->createAdmin();
        $course = $this->createCourse();
        $quiz = TrainingQuiz::create([
            'training_course_id' => $course->id,
            'training_lesson_id' => null,
            'title' => 'Attempted chapter quiz',
            'slug' => 'attempted-chapter-quiz',
            'is_chapter_quiz' => true,
            'seeder_key' => 'chapter:php/module/chapter',
            'status' => TrainingQuiz::STATUS_PUBLISHED,
            'total_marks' => 1,
            'passing_marks' => 1,
            'max_attempts' => 0,
        ]);
        $question = TrainingQuestion::create([
            'training_quiz_id' => $quiz->id,
            'training_course_id' => $course->id,
            'seeder_key' => 'authored-key',
            'question_type' => 'single_choice',
            'question_text' => 'Historical question?',
            'marks' => 1,
            'sort_order' => 1,
        ]);
        $option = $question->options()->create([
            'seeder_key' => 'a',
            'option_text' => 'Historical correct answer',
            'is_correct' => true,
            'sort_order' => 1,
        ]);
        $trainee = User::factory()->create();
        $attempt = TrainingQuizAttempt::create([
            'training_quiz_id' => $quiz->id,
            'user_id' => $trainee->id,
            'attempt_number' => 1,
            'question_order' => [$question->id],
            'started_at' => now(),
            'submitted_at' => now(),
            'status' => TrainingQuizAttempt::STATUS_EVALUATED,
            'score' => 1,
            'total_marks' => 1,
            'percentage' => 100,
            'is_passed' => true,
        ]);
        $answer = TrainingQuizAnswer::create([
            'training_quiz_attempt_id' => $attempt->id,
            'training_question_id' => $question->id,
            'selected_option_ids' => [$option->id],
            'is_correct' => true,
            'marks_awarded' => 1,
        ]);
        $this->actingAs($admin);
        $quizBefore = $quiz->fresh()->getAttributes();
        $attemptBefore = $attempt->fresh()->getAttributes();
        $answerBefore = (array) DB::table('training_quiz_answers')->where('id', $answer->id)->first();
        $lockedMessage = 'This quiz has trainee attempts and is locked to preserve its questions, settings, and historical results.';

        // 1. Editing an attempted quiz (GET edit & PUT update) redirects with user-friendly error
        $this->get(route('admin.training.quizzes.edit', $quiz))
            ->assertRedirect(route('admin.training.quizzes.show', $quiz))
            ->assertSessionHas('error', $lockedMessage);

        $this->get(route('admin.training.quizzes.show', $quiz))
            ->assertOk()
            ->assertSee('Locked:')
            ->assertSee('Edit and delete actions are disabled.')
            ->assertDontSee('Edit Settings')
            ->assertDontSee('Delete Quiz');

        $this->put(route('admin.training.quizzes.update', $quiz), [
            'training_course_id' => $course->id,
            'title' => 'Attempted rename',
            'slug' => $quiz->slug,
            'time_limit_minutes' => 15,
            'passing_marks' => 1,
            'max_attempts' => 2,
            'status' => TrainingQuiz::STATUS_PUBLISHED,
        ])->assertRedirect(route('admin.training.quizzes.show', $quiz))
            ->assertSessionHas('error', $lockedMessage);

        // 2. Changing Show Correct Answers redirects with user-friendly error
        $this->put(route('admin.training.quizzes.update', $quiz), [
            'training_course_id' => $course->id,
            'title' => $quiz->title,
            'slug' => $quiz->slug,
            'time_limit_minutes' => 0,
            'passing_marks' => 1,
            'max_attempts' => 0,
            'show_correct_answers' => '1',
            'status' => TrainingQuiz::STATUS_PUBLISHED,
        ])->assertRedirect(route('admin.training.quizzes.show', $quiz))
            ->assertSessionHas('error', $lockedMessage);

        // 3. Changing Show Results After Submission redirects with user-friendly error
        $this->put(route('admin.training.quizzes.update', $quiz), [
            'training_course_id' => $course->id,
            'title' => $quiz->title,
            'slug' => $quiz->slug,
            'time_limit_minutes' => 0,
            'passing_marks' => 1,
            'max_attempts' => 0,
            'show_results_after_submission' => '1',
            'status' => TrainingQuiz::STATUS_PUBLISHED,
        ])->assertRedirect(route('admin.training.quizzes.show', $quiz))
            ->assertSessionHas('error', $lockedMessage);

        // 4. Changing Randomize Questions redirects with user-friendly error
        $this->put(route('admin.training.quizzes.update', $quiz), [
            'training_course_id' => $course->id,
            'title' => $quiz->title,
            'slug' => $quiz->slug,
            'time_limit_minutes' => 0,
            'passing_marks' => 1,
            'max_attempts' => 0,
            'randomize_questions' => '1',
            'status' => TrainingQuiz::STATUS_PUBLISHED,
        ])->assertRedirect(route('admin.training.quizzes.show', $quiz))
            ->assertSessionHas('error', $lockedMessage);

        // 5. Deleting a question or quiz redirects with user-friendly error (no raw 409 page)
        $this->delete(route('admin.training.quizzes.destroy', $quiz))
            ->assertRedirect(route('admin.training.quizzes.show', $quiz))
            ->assertSessionHas('error', $lockedMessage);

        $this->delete(route('admin.training.quizzes.questions.destroy', [$quiz, $question]))
            ->assertRedirect(route('admin.training.quizzes.show', $quiz))
            ->assertSessionHas('error', $lockedMessage);

        // Other mutating question endpoints are also redirected consistently
        $this->post(route('admin.training.quizzes.questions.store', $quiz), [])
            ->assertRedirect(route('admin.training.quizzes.show', $quiz))
            ->assertSessionHas('error', $lockedMessage);

        $this->put(route('admin.training.quizzes.questions.update', [$quiz, $question]), [])
            ->assertRedirect(route('admin.training.quizzes.show', $quiz))
            ->assertSessionHas('error', $lockedMessage);

        $this->post(route('admin.training.quizzes.questions.reorder', $quiz), ['order' => [$question->id]])
            ->assertRedirect(route('admin.training.quizzes.show', $quiz))
            ->assertSessionHas('error', $lockedMessage);

        // JSON callers still receive HTTP 409 JSON response
        $this->deleteJson(route('admin.training.quizzes.questions.destroy', [$quiz, $question]))
            ->assertStatus(409)
            ->assertJson(['message' => $lockedMessage]);

        // Historical quiz, question, option, attempt, and answer records remain untouched
        $this->assertDatabaseHas('training_quizzes', ['id' => $quiz->id]);
        $this->assertSame($quizBefore, $quiz->fresh()->getAttributes());
        $this->assertSame('Historical question?', $question->fresh()->question_text);
        $this->assertSame('Historical correct answer', $option->fresh()->option_text);
        $this->assertSame($attemptBefore, $attempt->fresh()->getAttributes());
        $this->assertSame(
            $answerBefore,
            (array) DB::table('training_quiz_answers')->where('id', $answer->id)->first()
        );
    }

    private function createAdmin(): User
    {
        $role = Role::findOrCreate('Admin', 'web');
        $admin = User::factory()->create();
        $admin->assignRole($role);

        return $admin;
    }

    private function createCourse(string $slug = 'php', string $title = 'PHP'): TrainingCourse
    {
        return TrainingCourse::create([
            'title' => $title,
            'slug' => $slug,
            'technology' => $title,
            'difficulty' => 'Beginner',
            'status' => TrainingCourse::STATUS_PUBLISHED,
            'published_at' => now(),
        ]);
    }

    private function createChapterScope(string $slug, string $title): array
    {
        $course = $this->createCourse($slug, $title);
        $module = TrainingModule::create([
            'training_course_id' => $course->id,
            'title' => $title.' Module',
            'slug' => $slug.'-module',
            'status' => TrainingModule::STATUS_PUBLISHED,
            'published_at' => now(),
        ]);
        $lesson = TrainingLesson::create([
            'training_module_id' => $module->id,
            'title' => $title.' Chapter',
            'slug' => $slug.'-chapter',
            'short_description' => 'A chapter on immutable state and array updates.',
            'content' => [
                ['type' => 'paragraph', 'text' => 'The chapter explains immutable state and array updates for course progress.'],
            ],
            'status' => TrainingLesson::STATUS_PUBLISHED,
            'published_at' => now(),
        ]);

        return [$course, $module, $lesson];
    }

    public function test_admin_quizzes_group_dynamically_by_course_with_chapter_and_course_level_actions(): void
    {
        $admin = $this->createAdmin();
        [$courseA, $moduleA, $lessonA] = $this->createChapterScope('course-a', 'Course Alpha');
        [$courseB, $moduleB, $lessonB] = $this->createChapterScope('course-b', 'Future Course Beta');

        $chapterQuiz = TrainingQuiz::create([
            'training_course_id' => $courseA->id,
            'training_module_id' => $moduleA->id,
            'training_lesson_id' => $lessonA->id,
            'is_chapter_quiz' => true,
            'title' => 'Alpha Chapter Quiz',
            'slug' => 'alpha-chapter-quiz',
            'status' => TrainingQuiz::STATUS_DRAFT,
            'sort_order' => 1,
        ]);

        $courseQuiz = TrainingQuiz::create([
            'training_course_id' => $courseA->id,
            'is_chapter_quiz' => false,
            'title' => 'Alpha Final Assessment',
            'slug' => 'alpha-final-assessment',
            'status' => TrainingQuiz::STATUS_PUBLISHED,
            'sort_order' => 2,
        ]);

        $this->actingAs($admin)
            ->get(route('admin.training.quizzes.index'))
            ->assertOk()
            ->assertSee('Course Alpha')
            ->assertSee('Future Course Beta')
            ->assertSee('2 quizzes')
            ->assertSee('1 chapter, 1 other')
            ->assertSee('0 quizzes')
            ->assertSee(route('admin.training.quizzes.course', $courseA), false)
            ->assertSee(route('admin.training.quizzes.course', $courseB), false);

        $this->actingAs($admin)
            ->get(route('admin.training.quizzes.course', $courseA))
            ->assertOk()
            ->assertSee($moduleA->title)
            ->assertSee($lessonA->title)
            ->assertSee($courseQuiz->title)
            ->assertSee('Course &amp; Module Quizzes', false)
            ->assertSee(route('admin.training.quizzes.show', $chapterQuiz), false)
            ->assertSee(route('admin.training.quizzes.edit', $chapterQuiz), false)
            ->assertSee('Publish')
            ->assertSee('Unpublish');

        $this->actingAs($admin)
            ->get(route('admin.training.quizzes.course', ['course' => $courseA, 'status' => 'draft']))
            ->assertOk()
            ->assertSee($lessonA->title)
            ->assertDontSee($courseQuiz->title);

        $traineeRole = Role::firstOrCreate(['name' => 'Trainee', 'guard_name' => 'web']);
        $trainee = User::factory()->create();
        $trainee->assignRole($traineeRole);

        $this->actingAs($trainee)
            ->get(route('admin.training.quizzes.course', $courseA))
            ->assertForbidden();
    }
}
