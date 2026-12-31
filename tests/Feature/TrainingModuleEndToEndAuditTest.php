<?php

namespace Tests\Feature;

use App\Models\TrainingCourse;
use App\Models\TrainingEnrollment;
use App\Models\TrainingLesson;
use App\Models\TrainingLessonProgress;
use App\Models\TrainingModule;
use App\Models\TrainingQuestion;
use App\Models\TrainingQuiz;
use App\Models\TrainingQuizAnswer;
use App\Models\TrainingQuizAttempt;
use App\Models\User;
use App\Services\TrainingChapterQuizService;
use App\Services\TrainingProgressService;
use Database\Seeders\PhpCourseContentSeeder;
use Database\Seeders\TrainingCourseSeeder;
use Database\Seeders\TrainingCurriculumSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class TrainingModuleEndToEndAuditTest extends TestCase
{
    use RefreshDatabase;

    private function createAdmin(): User
    {
        $role = Role::findOrCreate('Admin', 'web');
        $admin = User::factory()->create();
        $admin->assignRole($role);

        return $admin;
    }

    private function createTrainee(string $email = ''): User
    {
        $role = Role::findOrCreate('Trainee', 'web');
        $trainee = $email !== ''
            ? User::factory()->create(['email' => $email])
            : User::factory()->create();
        $trainee->assignRole($role);

        return $trainee;
    }

    private function createPublishedCourseWithLessons(
        string $slug,
        string $title,
        array $lessonSlugs = ['chapter-one', 'chapter-two']
    ): array {
        $course = TrainingCourse::create([
            'title' => $title,
            'slug' => $slug,
            'technology' => $title,
            'difficulty' => 'Beginner',
            'status' => TrainingCourse::STATUS_PUBLISHED,
            'published_at' => now(),
        ]);

        $module = TrainingModule::create([
            'training_course_id' => $course->id,
            'title' => $title.' Module',
            'slug' => $slug.'-module',
            'status' => TrainingModule::STATUS_PUBLISHED,
            'published_at' => now(),
        ]);

        $lessons = [];
        foreach ($lessonSlugs as $index => $lessonSlug) {
            $lessons[] = TrainingLesson::create([
                'training_module_id' => $module->id,
                'title' => $title.' Chapter '.($index + 1),
                'slug' => $lessonSlug,
                'short_description' => "Core concepts for {$title} chapter ".($index + 1).'.',
                'content' => [
                    ['type' => 'paragraph', 'text' => "This chapter covers essential {$title} concept number ".($index + 1).' with practical examples.'],
                ],
                'sort_order' => $index + 1,
                'status' => TrainingLesson::STATUS_PUBLISHED,
                'published_at' => now(),
            ]);
        }

        return [$course, $module, $lessons];
    }

    private function createValidChapterQuiz(
        TrainingCourse $course,
        TrainingModule $module,
        TrainingLesson $lesson,
        string $status = TrainingQuiz::STATUS_PUBLISHED,
        int $questionCount = 5,
        int $marksPerQuestion = 1,
        int $passingMarks = 3,
        array $overrides = []
    ): TrainingQuiz {
        $excerpt = $lesson->content[0]['text'];
        $quiz = TrainingQuiz::create(array_merge([
            'training_course_id' => $course->id,
            'training_module_id' => $module->id,
            'training_lesson_id' => $lesson->id,
            'is_chapter_quiz' => true,
            'title' => $lesson->title.' Quiz',
            'slug' => $module->slug.'-'.$lesson->slug.'-chapter-quiz',
            'description' => 'Chapter check for '.$lesson->title,
            'time_limit_minutes' => 0,
            'total_marks' => $questionCount * $marksPerQuestion,
            'passing_marks' => $passingMarks,
            'max_attempts' => 0,
            'randomize_questions' => false,
            'randomize_options' => false,
            'show_results_after_submission' => true,
            'show_correct_answers' => true,
            'status' => $status,
            'published_at' => $status === TrainingQuiz::STATUS_PUBLISHED ? now() : null,
            'sort_order' => $lesson->sort_order,
        ], $overrides));

        for ($i = 1; $i <= $questionCount; $i++) {
            $question = TrainingQuestion::create([
                'training_quiz_id' => $quiz->id,
                'training_course_id' => $course->id,
                'training_lesson_id' => $lesson->id,
                'question_type' => 'single_choice',
                'topic' => $lesson->title,
                'question_text' => "Question {$i} for {$lesson->slug}: which statement matches the lesson?",
                'explanation' => "This explanation confirms why option B is correct for question {$i} based on the chapter content.",
                'source_excerpt' => $excerpt,
                'marks' => $marksPerQuestion,
                'sort_order' => $i,
            ]);

            $question->options()->createMany([
                ['option_text' => "Distractor A for Q{$i}", 'is_correct' => false, 'sort_order' => 1],
                ['option_text' => "Correct Answer B for Q{$i}", 'is_correct' => true, 'sort_order' => 2],
                ['option_text' => "Distractor C for Q{$i}", 'is_correct' => false, 'sort_order' => 3],
            ]);
        }

        return $quiz->load('questions.options');
    }

    public function test_flow_01_admin_creates_and_publishes_course_module_and_lessons(): void
    {
        $admin = $this->createAdmin();
        $this->actingAs($admin);

        // Create draft course
        $this->post(route('admin.training.courses.store'), [
            'title' => 'TypeScript Foundations',
            'slug' => 'typescript-foundations',
            'technology' => 'TypeScript',
            'difficulty' => 'Beginner',
            'short_description' => 'Learn static typing with TypeScript.',
            'duration_minutes' => 120,
            'status' => TrainingCourse::STATUS_DRAFT,
        ])->assertRedirect();

        $course = TrainingCourse::where('slug', 'typescript-foundations')->firstOrFail();
        $this->assertFalse($course->isPublished());
        $this->assertNull($course->published_at);

        // Create draft module
        $this->post(route('admin.training.courses.modules.store', $course), [
            'title' => 'Core Types',
            'slug' => 'core-types',
            'short_description' => 'Primitives, unions, and interfaces.',
            'status' => TrainingModule::STATUS_DRAFT,
        ])->assertRedirect();

        $module = TrainingModule::where('slug', 'core-types')->firstOrFail();
        $this->assertSame($course->id, $module->training_course_id);
        $this->assertFalse($module->isPublished());

        // Create draft lesson with JSON content blocks
        $this->post(route('admin.training.courses.modules.lessons.store', [$course, $module]), [
            'title' => 'Generics Basics',
            'slug' => 'generics-basics',
            'short_description' => 'Write reusable type-safe functions.',
            'lesson_type' => 'article',
            'content_blocks' => json_encode([
                ['type' => 'paragraph', 'text' => 'Generics allow functions and classes to work with any type while preserving type safety.'],
            ]),
            'duration_minutes' => 20,
            'status' => TrainingLesson::STATUS_DRAFT,
        ])->assertRedirect();

        $lesson = TrainingLesson::where('slug', 'generics-basics')->firstOrFail();
        $this->assertSame($module->id, $lesson->training_module_id);
        $this->assertFalse($lesson->isPublished());
        $this->assertFalse($course->fresh()->hasPublishedCurriculum());

        // Publish lesson, module, course
        $this->patch(route('admin.training.courses.modules.lessons.toggle-publish', [$course, $module, $lesson]))->assertRedirect();
        $this->patch(route('admin.training.courses.modules.toggle-publish', [$course, $module]))->assertRedirect();
        $this->patch(route('admin.training.courses.toggle-publish', $course))->assertRedirect();

        $this->assertTrue($course->fresh()->isPublished());
        $this->assertNotNull($course->fresh()->published_at);
        $this->assertTrue($module->fresh()->isPublished());
        $this->assertTrue($lesson->fresh()->isPublished());
        $this->assertTrue($course->fresh()->hasPublishedCurriculum());

        // Cross-course hierarchy guard
        [$otherCourse] = $this->createPublishedCourseWithLessons('other-course', 'Other Course');
        $this->get(route('admin.training.courses.modules.show', [$otherCourse, $module]))->assertNotFound();
        $this->get(route('admin.training.courses.modules.lessons.edit', [$otherCourse, $module, $lesson]))->assertNotFound();
    }

    public function test_flow_02_chapter_quizzes_link_correctly_and_reject_relinking(): void
    {
        $admin = $this->createAdmin();
        [$course, $module, [$lesson1, $lesson2]] = $this->createPublishedCourseWithLessons('go', 'Go');
        $this->actingAs($admin);

        $this->post(route('admin.training.quizzes.chapters.store', [$course, $module, $lesson1]))->assertRedirect();
        $quiz1 = TrainingQuiz::where('training_lesson_id', $lesson1->id)->firstOrFail();
        $this->assertTrue($quiz1->is_chapter_quiz);
        $this->assertSame($course->id, $quiz1->training_course_id);
        $this->assertSame($module->id, $quiz1->training_module_id);
        $this->assertSame($lesson1->id, $quiz1->training_lesson_id);

        // Idempotent creation
        $this->post(route('admin.training.quizzes.chapters.store', [$course, $module, $lesson1]))
            ->assertRedirect(route('admin.training.quizzes.show', $quiz1));
        $this->assertSame(1, TrainingQuiz::where('training_lesson_id', $lesson1->id)->count());

        // Reject re-linking chapter quiz to a different lesson
        $this->put(route('admin.training.quizzes.update', $quiz1), [
            'training_course_id' => $course->id,
            'training_module_id' => $module->id,
            'training_lesson_id' => $lesson2->id,
            'title' => $quiz1->title,
            'slug' => $quiz1->slug,
            'time_limit_minutes' => 0,
            'passing_marks' => 3,
            'max_attempts' => 0,
            'status' => TrainingQuiz::STATUS_DRAFT,
        ])->assertSessionHasErrors('training_lesson_id');

        // Generic create form sets is_chapter_quiz = false even when module and lesson are selected
        $this->post(route('admin.training.quizzes.store'), [
            'training_course_id' => $course->id,
            'training_module_id' => $module->id,
            'training_lesson_id' => $lesson2->id,
            'title' => 'Lesson 2 Manual Quiz',
            'slug' => 'lesson-2-manual-quiz',
            'time_limit_minutes' => 15,
            'passing_marks' => 3,
            'max_attempts' => 1,
            'status' => TrainingQuiz::STATUS_DRAFT,
        ])->assertRedirect();

        $manualQuiz = TrainingQuiz::where('slug', 'lesson-2-manual-quiz')->firstOrFail();
        $this->assertFalse($manualQuiz->is_chapter_quiz); // DEFECT NOTE: not treated as chapter quiz in trainee portal
    }

    public function test_flow_03_and_04_course_assignments_and_trainee_isolation(): void
    {
        $admin = $this->createAdmin();
        $traineeA = $this->createTrainee('alice@example.com');
        $traineeB = $this->createTrainee('bob@example.com');

        [$courseA, $moduleA, [$lessonA1, $lessonA2]] = $this->createPublishedCourseWithLessons('alpha', 'Alpha');
        [$courseB, $moduleB, [$lessonB1]] = $this->createPublishedCourseWithLessons('beta', 'Beta', ['beta-one']);
        $quizA1 = $this->createValidChapterQuiz($courseA, $moduleA, $lessonA1);
        $quizB1 = $this->createValidChapterQuiz($courseB, $moduleB, $lessonB1);

        $draftCourse = TrainingCourse::create([
            'title' => 'Draft Gamma',
            'slug' => 'draft-gamma',
            'technology' => 'Gamma',
            'difficulty' => 'Beginner',
            'status' => TrainingCourse::STATUS_DRAFT,
        ]);

        // Admin cannot enroll in draft course or non-Trainee user
        $this->actingAs($admin);
        $this->post(route('admin.training.enrollments.store'), [
            'user_id' => $traineeA->id,
            'course_ids' => [$draftCourse->id],
        ])->assertSessionHasErrors('course_ids');

        $this->post(route('admin.training.enrollments.store'), [
            'user_id' => $admin->id,
            'course_ids' => [$courseA->id],
        ])->assertSessionHasErrors('user_id');

        // Assign Course A to Alice, Course B to Bob
        $this->post(route('admin.training.enrollments.store'), [
            'user_id' => $traineeA->id,
            'course_ids' => [$courseA->id],
        ])->assertRedirect(route('admin.training.enrollments'));

        $this->post(route('admin.training.enrollments.store'), [
            'user_id' => $traineeB->id,
            'course_ids' => [$courseB->id],
        ])->assertRedirect(route('admin.training.enrollments'));

        // Duplicate active enrollment rejected
        $this->post(route('admin.training.enrollments.store'), [
            'user_id' => $traineeA->id,
            'course_ids' => [$courseA->id],
        ])->assertSessionHasErrors('course_ids');

        // Alice sees only Course A and cannot access Course B
        $this->actingAs($traineeA)
            ->get(route('training.my-courses'))
            ->assertOk()
            ->assertSee('Alpha')
            ->assertDontSee('Beta');

        $this->get(route('training.my-courses.show', $courseB))->assertForbidden();
        $this->get(route('training.my-courses.continue', $courseB))->assertForbidden();
        $this->get(route('training.my-courses.lesson', [$courseB, $lessonB1]))->assertForbidden();
        $this->post(route('training.my-courses.lesson.complete', [$courseB, $lessonB1]))->assertForbidden();
        $this->get(route('training.quizzes.course', $courseB))->assertNotFound();
        $this->get(route('training.my-courses.quizzes.show', [$courseB, $quizB1]))->assertForbidden();
        $this->get(route('admin.training.quizzes.index'))->assertForbidden();

        // Bob cannot access Alice's attempts
        app(TrainingProgressService::class)->markLessonComplete($traineeA, $courseA, $lessonA1);
        app(TrainingProgressService::class)->markLessonComplete($traineeB, $courseB, $lessonB1);
        $this->actingAs($traineeA)->post(route('training.my-courses.quizzes.start', [$courseA, $quizA1]));
        $aliceAttempt = TrainingQuizAttempt::where('user_id', $traineeA->id)->firstOrFail();

        $this->actingAs($traineeB)
            ->get(route('training.my-courses.quizzes.attempt', [$courseA, $quizA1, $aliceAttempt]))
            ->assertForbidden();

        // Cancelled enrollment revokes access
        $enrollmentA = TrainingEnrollment::where('user_id', $traineeA->id)->where('training_course_id', $courseA->id)->firstOrFail();
        $this->actingAs($admin)->patch(route('admin.training.enrollments.cancel', $enrollmentA))->assertRedirect();

        $this->actingAs($traineeA)
            ->get(route('training.my-courses.show', $courseA))
            ->assertForbidden();
        $this->get(route('training.my-courses.quizzes.show', [$courseA, $quizA1]))
            ->assertForbidden();

        // FIX #6: /training/my-progress excludes attempts from cancelled enrollment
        $this->actingAs($traineeA)
            ->get(route('training.my-progress'))
            ->assertOk()
            ->assertDontSee($quizA1->title)
            ->assertSee('0 available');

        // Reactivate restores access
        $this->actingAs($admin)->patch(route('admin.training.enrollments.reactivate', $enrollmentA))->assertRedirect();
        $this->actingAs($traineeA)
            ->get(route('training.my-courses.show', $courseA))
            ->assertOk();

        // Complete Course A for Alice; FIX #7: duplicate enrollment rejected when existing enrollment is completed
        app(TrainingProgressService::class)->markLessonComplete($traineeA, $courseA, $lessonA2);
        $this->assertSame(TrainingEnrollment::STATUS_COMPLETED, $enrollmentA->fresh()->status);

        $this->actingAs($admin)->post(route('admin.training.enrollments.store'), [
            'user_id' => $traineeA->id,
            'course_ids' => [$courseA->id],
        ])->assertSessionHasErrors('course_ids');
        $this->assertSame(1, TrainingEnrollment::where('user_id', $traineeA->id)->where('training_course_id', $courseA->id)->count());

        // FIX #7 regression: reactivating a cancelled enrollment while a completed enrollment exists is rejected
        $cancelledDuplicate = TrainingEnrollment::create([
            'user_id' => $traineeA->id,
            'training_course_id' => $courseA->id,
            'status' => TrainingEnrollment::STATUS_CANCELLED,
        ]);
        $this->actingAs($admin)
            ->patch(route('admin.training.enrollments.reactivate', $cancelledDuplicate))
            ->assertSessionHasErrors('status');
        $this->assertSame(TrainingEnrollment::STATUS_CANCELLED, $cancelledDuplicate->fresh()->status);

        // Admin without Trainee role cannot access trainee portal
        $this->actingAs($admin)->get(route('training.dashboard'))->assertForbidden();
    }

    public function test_flow_05_and_06_only_completed_lesson_unlocks_its_own_quiz(): void
    {
        $trainee = $this->createTrainee();
        [$course, $module, [$lesson1, $lesson2]] = $this->createPublishedCourseWithLessons('rust', 'Rust');
        $quiz1 = $this->createValidChapterQuiz($course, $module, $lesson1);
        $quiz2 = $this->createValidChapterQuiz($course, $module, $lesson2);

        TrainingEnrollment::create([
            'user_id' => $trainee->id,
            'training_course_id' => $course->id,
            'status' => TrainingEnrollment::STATUS_ACTIVE,
        ]);

        // Visiting lesson 1 only records access (completed_at remains null) -> quiz still locked
        $this->actingAs($trainee)
            ->get(route('training.my-courses.lesson', [$course, $lesson1]))
            ->assertOk()
            ->assertSee('Mark as Read')
            ->assertDontSee('Take Quiz');

        $progress = TrainingLessonProgress::where('user_id', $trainee->id)->where('training_lesson_id', $lesson1->id)->firstOrFail();
        $this->assertNotNull($progress->started_at);
        $this->assertNull($progress->completed_at);

        $this->get(route('training.my-courses.quizzes.show', [$course, $quiz1]))->assertForbidden();
        $this->post(route('training.my-courses.quizzes.start', [$course, $quiz1]))->assertForbidden();
        $this->get(route('training.my-courses.quizzes.show', [$course, $quiz2]))->assertForbidden();

        // Mark only lesson 1 as read -> quiz 1 unlocks, quiz 2 remains locked
        $this->post(route('training.my-courses.lesson.complete', [$course, $lesson1]))
            ->assertRedirect(route('training.my-courses.lesson', [$course, $lesson1]));

        $this->get(route('training.my-courses.quizzes.show', [$course, $quiz1]))->assertOk();
        $this->get(route('training.my-courses.quizzes.show', [$course, $quiz2]))->assertForbidden();

        $this->get(route('training.quizzes.course', $course))
            ->assertOk()
            ->assertSee('Chapter 1 Quiz')
            ->assertSee('Chapter 2 Quiz locked until read');

        // Cross-course quiz URL mismatch returns 404
        [$otherCourse] = $this->createPublishedCourseWithLessons('other-rust', 'Other Rust');
        TrainingEnrollment::create([
            'user_id' => $trainee->id,
            'training_course_id' => $otherCourse->id,
            'status' => TrainingEnrollment::STATUS_ACTIVE,
        ]);
        $this->get(route('training.my-courses.quizzes.show', [$otherCourse, $quiz1]))->assertNotFound();
    }

    public function test_flow_07_and_08_scoring_boundaries_option_spoofing_and_settings_audit(): void
    {
        $admin = $this->createAdmin();
        $trainee = $this->createTrainee();
        [$course, $module, [$lesson]] = $this->createPublishedCourseWithLessons('python', 'Python', ['intro']);
        $quiz = $this->createValidChapterQuiz($course, $module, $lesson, TrainingQuiz::STATUS_PUBLISHED, 5, 1, 3);

        TrainingEnrollment::create([
            'user_id' => $trainee->id,
            'training_course_id' => $course->id,
            'status' => TrainingEnrollment::STATUS_ACTIVE,
        ]);
        app(TrainingProgressService::class)->markLessonComplete($trainee, $course, $lesson);

        $questions = $quiz->questions->values();

        // Attempt 1: 3/5 exact passing mark -> Passed
        $this->actingAs($trainee)->post(route('training.my-courses.quizzes.start', [$course, $quiz]));
        $attempt1 = TrainingQuizAttempt::where('user_id', $trainee->id)->where('attempt_number', 1)->firstOrFail();

        // Ensure attempt page does NOT leak correct answer or explanation
        $this->get(route('training.my-courses.quizzes.attempt', [$course, $quiz, $attempt1]))
            ->assertOk()
            ->assertDontSee('Correct answer')
            ->assertDontSee($questions[0]->explanation);

        $answers3 = [
            $questions[0]->id => ['option_id' => $questions[0]->options->firstWhere('is_correct', true)->id],
            $questions[1]->id => ['option_id' => $questions[1]->options->firstWhere('is_correct', true)->id],
            $questions[2]->id => ['option_id' => $questions[2]->options->firstWhere('is_correct', true)->id],
            $questions[3]->id => ['option_id' => $questions[3]->options->firstWhere('is_correct', false)->id],
            // Spoof option ID from question 0 into question 4 -> must score 0
            $questions[4]->id => ['option_id' => $questions[0]->options->firstWhere('is_correct', true)->id],
        ];
        $this->post(route('training.my-courses.quizzes.submit', [$course, $quiz, $attempt1]), ['answers' => $answers3])
            ->assertRedirect(route('training.my-courses.quizzes.result', [$course, $quiz, $attempt1]));

        $attempt1->refresh();
        $this->assertSame(3.0, $attempt1->score);
        $this->assertSame(5, $attempt1->total_marks);
        $this->assertSame(60.0, $attempt1->percentage);
        $this->assertTrue($attempt1->is_passed);

        // Attempt 2: 2/5 below passing mark -> Not Passed
        $this->post(route('training.my-courses.quizzes.start', [$course, $quiz]));
        $attempt2 = TrainingQuizAttempt::where('user_id', $trainee->id)->where('attempt_number', 2)->firstOrFail();
        $answers2 = [
            $questions[0]->id => ['option_id' => $questions[0]->options->firstWhere('is_correct', true)->id],
            $questions[1]->id => ['option_id' => $questions[1]->options->firstWhere('is_correct', true)->id],
        ];
        $this->post(route('training.my-courses.quizzes.submit', [$course, $quiz, $attempt2]), ['answers' => $answers2]);

        $attempt2->refresh();
        $this->assertSame(2.0, $attempt2->score);
        $this->assertSame(40.0, $attempt2->percentage);
        $this->assertFalse($attempt2->is_passed);

        // Attempt 3: empty submission -> 0/5 Not Passed
        $this->post(route('training.my-courses.quizzes.start', [$course, $quiz]));
        $attempt3 = TrainingQuizAttempt::where('user_id', $trainee->id)->where('attempt_number', 3)->firstOrFail();
        $this->post(route('training.my-courses.quizzes.submit', [$course, $quiz, $attempt3]), []);
        $attempt3->refresh();
        $this->assertSame(0.0, $attempt3->score);
        $this->assertFalse($attempt3->is_passed);

        // Historical attempts and answers remain intact
        $this->assertSame(3, TrainingQuizAttempt::where('training_quiz_id', $quiz->id)->count());
        $this->assertSame(15, TrainingQuizAnswer::whereIn('training_quiz_attempt_id', [$attempt1->id, $attempt2->id, $attempt3->id])->count());

        // FIX #2: Editing lesson text does NOT hide already-attempted quiz or its historical results
        $lesson->update([
            'content' => [
                ['type' => 'paragraph', 'text' => 'Completely rewritten lesson text without the old excerpt phrase.'],
            ],
        ]);
        $this->assertTrue(app(TrainingChapterQuizService::class)->isAvailable($quiz->fresh()));
        $this->get(route('training.my-courses.quizzes.result', [$course, $quiz, $attempt1]))
            ->assertOk()
            ->assertSee('Total Score')
            ->assertSee('Passed');
        $this->get(route('training.my-courses.quizzes.show', [$course, $quiz]))->assertOk();
        $this->get(route('training.my-progress'))->assertOk()->assertSee($quiz->title)->assertSee('1 available');

        // Unattempted quiz with mismatched excerpt remains invalid for authoring/availability
        [$c2, $m2, [$unattemptedLesson]] = $this->createPublishedCourseWithLessons('python-two', 'Python Two', ['unattempted']);
        $unattemptedQuiz = $this->createValidChapterQuiz($c2, $m2, $unattemptedLesson);
        TrainingEnrollment::create([
            'user_id' => $trainee->id,
            'training_course_id' => $c2->id,
            'status' => TrainingEnrollment::STATUS_ACTIVE,
        ]);
        app(TrainingProgressService::class)->markLessonComplete($trainee, $c2, $unattemptedLesson);
        $unattemptedLesson->update([
            'content' => [
                ['type' => 'paragraph', 'text' => 'Edited content before any attempt existed.'],
            ],
        ]);
        $this->assertFalse(app(TrainingChapterQuizService::class)->isAvailable($unattemptedQuiz->fresh()));
        $this->get(route('training.my-courses.quizzes.show', [$c2, $unattemptedQuiz]))->assertNotFound();

        // Admin still cannot edit attempted quiz (redirected with user-friendly locked error)
        $this->actingAs($admin)
            ->put(route('admin.training.quizzes.questions.update', [$quiz, $questions[0]]), [
                'question_type' => 'single_choice',
                'question_text' => $questions[0]->question_text,
                'explanation' => $questions[0]->explanation,
                'source_excerpt' => 'Completely rewritten lesson text without the old excerpt phrase.',
                'marks' => 1,
                'correct_option' => '1',
                'options' => [
                    ['key' => '0', 'option_text' => 'A'],
                    ['key' => '1', 'option_text' => 'B'],
                    ['key' => '2', 'option_text' => 'C'],
                ],
            ])
            ->assertRedirect(route('admin.training.quizzes.show', $quiz))
            ->assertSessionHas('error');
    }

    public function test_flow_09_quiz_settings_enforced_and_passing_marks_recalculated(): void
    {
        $admin = $this->createAdmin();
        $trainee = $this->createTrainee();
        [$course, $module, [$lesson]] = $this->createPublishedCourseWithLessons('sql', 'SQL', ['queries']);

        // Create chapter quiz via Admin endpoint -> passing_marks starts at 0 for 0 questions
        $this->actingAs($admin)->post(route('admin.training.quizzes.chapters.store', [$course, $module, $lesson]));
        $quiz = TrainingQuiz::where('training_lesson_id', $lesson->id)->firstOrFail();
        $this->assertSame(0, $quiz->passing_marks);

        // FIX #3: Adding 7 questions recalculates passing_marks to ceil(question_count / 2)
        $expectedPassingByCount = [1 => 1, 2 => 1, 3 => 2, 4 => 2, 5 => 3, 6 => 3, 7 => 4];
        $excerpt = $lesson->content[0]['text'];
        for ($i = 1; $i <= 7; $i++) {
            $this->post(route('admin.training.quizzes.questions.store', $quiz), [
                'question_type' => 'single_choice',
                'question_text' => "SQL question {$i}?",
                'explanation' => "This detailed SQL explanation covers concept {$i} accurately.",
                'source_excerpt' => $excerpt,
                'marks' => 1,
                'correct_option' => '0',
                'options' => [
                    ['key' => '0', 'option_text' => "Option A {$i}"],
                    ['key' => '1', 'option_text' => "Option B {$i}"],
                    ['key' => '2', 'option_text' => "Option C {$i}"],
                ],
            ])->assertRedirect();
            $quiz->refresh();
            $this->assertSame($i, $quiz->total_marks);
            $this->assertSame($expectedPassingByCount[$i], $quiz->passing_marks);
        }

        // Delete 7th question -> recalculates down to ceil(6/2)=3, then re-add 7th -> 4
        $lastQuestion = $quiz->questions()->latest('id')->firstOrFail();
        $this->delete(route('admin.training.quizzes.questions.destroy', [$quiz, $lastQuestion]))->assertRedirect();
        $this->assertSame(3, $quiz->fresh()->passing_marks);

        $this->post(route('admin.training.quizzes.questions.store', $quiz), [
            'question_type' => 'single_choice',
            'question_text' => 'SQL question 7 restored?',
            'explanation' => 'This detailed SQL explanation covers restored concept 7 accurately.',
            'source_excerpt' => $excerpt,
            'marks' => 1,
            'correct_option' => '0',
            'options' => [
                ['key' => '0', 'option_text' => 'Option A 7'],
                ['key' => '1', 'option_text' => 'Option B 7'],
                ['key' => '2', 'option_text' => 'Option C 7'],
            ],
        ])->assertRedirect();
        $this->assertSame(4, $quiz->fresh()->passing_marks);

        // FIX #4: Reject passing_marks > total_marks
        $this->put(route('admin.training.quizzes.update', $quiz), [
            'training_course_id' => $course->id,
            'training_module_id' => $module->id,
            'training_lesson_id' => $lesson->id,
            'title' => $quiz->title,
            'slug' => $quiz->slug,
            'time_limit_minutes' => 10,
            'passing_marks' => 99,
            'max_attempts' => 1,
            'status' => TrainingQuiz::STATUS_PUBLISHED,
        ])->assertSessionHasErrors('passing_marks');

        // Configure valid restrictive settings: max_attempts=1, time_limit=10, randomize_questions=true, show_results=false, show_correct_answers=false
        $this->put(route('admin.training.quizzes.update', $quiz), [
            'training_course_id' => $course->id,
            'training_module_id' => $module->id,
            'training_lesson_id' => $lesson->id,
            'title' => $quiz->title,
            'slug' => $quiz->slug,
            'time_limit_minutes' => 10,
            'passing_marks' => 4,
            'max_attempts' => 1,
            'randomize_questions' => '1',
            'status' => TrainingQuiz::STATUS_PUBLISHED,
        ])->assertRedirect();

        $quiz->refresh();
        $this->assertSame(4, $quiz->passing_marks);
        $this->assertFalse($quiz->show_results_after_submission);
        $this->assertFalse($quiz->show_correct_answers);

        TrainingEnrollment::create([
            'user_id' => $trainee->id,
            'training_course_id' => $course->id,
            'status' => TrainingEnrollment::STATUS_ACTIVE,
        ]);
        app(TrainingProgressService::class)->markLessonComplete($trainee, $course, $lesson);

        // FIX #1: Show page reflects time limit & max attempts
        $this->actingAs($trainee)
            ->get(route('training.my-courses.quizzes.show', [$course, $quiz]))
            ->assertOk()
            ->assertSee('10 minutes limit')
            ->assertSee('1 attempt max (1 left)')
            ->assertDontSee('Unlimited attempts');

        // FIX #1: start() sets expires_at and keeps all question IDs in question_order
        $this->post(route('training.my-courses.quizzes.start', [$course, $quiz]));
        $attempt1 = TrainingQuizAttempt::where('user_id', $trainee->id)->where('attempt_number', 1)->firstOrFail();
        $this->assertNotNull($attempt1->expires_at);
        $this->assertEqualsCanonicalizing(
            $quiz->questions()->pluck('id')->all(),
            $attempt1->question_order
        );

        // Attempt page renders timer
        $this->get(route('training.my-courses.quizzes.attempt', [$course, $quiz, $attempt1]))
            ->assertOk()
            ->assertSee('quiz-timer', false);

        // Double start returns existing in-progress attempt
        $this->post(route('training.my-courses.quizzes.start', [$course, $quiz]))
            ->assertRedirect(route('training.my-courses.quizzes.attempt', [$course, $quiz, $attempt1]));

        // Submit attempt 1 -> FIX #1: result page hides score, Pass/Fail, Correct answer, Explanation, and Retry Quiz
        $this->post(route('training.my-courses.quizzes.submit', [$course, $quiz, $attempt1]), []);
        $this->get(route('training.my-courses.quizzes.result', [$course, $quiz, $attempt1]))
            ->assertOk()
            ->assertSee('Results are hidden for this quiz.')
            ->assertDontSee('Total Score')
            ->assertDontSee('Correct answer')
            ->assertDontSee('Explanation')
            ->assertDontSee('Retry Quiz');

        // Attempt history on show page also hides score and shows maximum attempts reached
        $this->get(route('training.my-courses.quizzes.show', [$course, $quiz]))
            ->assertOk()
            ->assertSee('Maximum attempts reached')
            ->assertSee('Hidden');

        // Re-submit evaluated attempt redirects cleanly to result without modifying
        $this->post(route('training.my-courses.quizzes.submit', [$course, $quiz, $attempt1]), [])
            ->assertRedirect(route('training.my-courses.quizzes.result', [$course, $quiz, $attempt1]));

        // FIX #1: max_attempts = 1 blocks attempt #2
        $this->post(route('training.my-courses.quizzes.start', [$course, $quiz]))
            ->assertRedirect(route('training.my-courses.quizzes.show', [$course, $quiz]))
            ->assertSessionHas('error');
        $this->assertSame(1, TrainingQuizAttempt::where('user_id', $trainee->id)->count());
    }

    public function test_regression_visibility_modes_time_expiry_and_question_randomization(): void
    {
        $trainee = $this->createTrainee('settings@example.com');
        [$course, $module, [$lesson]] = $this->createPublishedCourseWithLessons('settings-course', 'Settings Course', ['settings-lesson']);
        $quiz = $this->createValidChapterQuiz($course, $module, $lesson, TrainingQuiz::STATUS_PUBLISHED, 8, 1, 4, [
            'time_limit_minutes' => 5,
            'max_attempts' => 2,
            'randomize_questions' => true,
            'show_results_after_submission' => true,
            'show_correct_answers' => false,
        ]);

        TrainingEnrollment::create([
            'user_id' => $trainee->id,
            'training_course_id' => $course->id,
            'status' => TrainingEnrollment::STATUS_ACTIVE,
        ]);
        app(TrainingProgressService::class)->markLessonComplete($trainee, $course, $lesson);

        $orderedIds = $quiz->questions()->pluck('id')->all();
        $sawDifferentOrder = false;
        for ($try = 0; $try < 10; $try++) {
            $tmpQuiz = TrainingQuiz::find($quiz->id);
            TrainingQuizAttempt::where('user_id', $trainee->id)->where('training_quiz_id', $tmpQuiz->id)->delete();
            $this->actingAs($trainee)->post(route('training.my-courses.quizzes.start', [$course, $tmpQuiz]));
            $a = TrainingQuizAttempt::where('user_id', $trainee->id)->firstOrFail();
            if ($a->question_order !== $orderedIds) {
                $sawDifferentOrder = true;
                break;
            }
        }
        $this->assertTrue($sawDifferentOrder, 'Expected randomize_questions to shuffle question_order.');

        // Expire attempt #1 via expires_at in the past -> submit rejected as expired
        $attempt1 = TrainingQuizAttempt::where('user_id', $trainee->id)->firstOrFail();
        $attempt1->update(['expires_at' => now()->subMinute()]);
        $allCorrect = $quiz->questions->mapWithKeys(fn ($q) => [
            $q->id => ['option_id' => $q->options->firstWhere('is_correct', true)->id],
        ])->all();

        $this->actingAs($trainee)
            ->post(route('training.my-courses.quizzes.submit', [$course, $quiz, $attempt1]), ['answers' => $allCorrect])
            ->assertRedirect(route('training.my-courses.quizzes.result', [$course, $quiz, $attempt1]))
            ->assertSessionHas('error');

        $attempt1->refresh();
        $this->assertSame(TrainingQuizAttempt::STATUS_EXPIRED, $attempt1->status);
        $this->assertSame(0.0, $attempt1->score);
        $this->assertFalse($attempt1->is_passed);

        // Attempt #2 allowed (max_attempts = 2); submit valid answers -> score visible, correct answers & explanations hidden
        $this->post(route('training.my-courses.quizzes.start', [$course, $quiz]));
        $attempt2 = TrainingQuizAttempt::where('user_id', $trainee->id)->where('attempt_number', 2)->firstOrFail();
        $this->post(route('training.my-courses.quizzes.submit', [$course, $quiz, $attempt2]), ['answers' => $allCorrect])
            ->assertRedirect(route('training.my-courses.quizzes.result', [$course, $quiz, $attempt2]));

        $this->get(route('training.my-courses.quizzes.result', [$course, $quiz, $attempt2]))
            ->assertOk()
            ->assertSee('Total Score')
            ->assertSee('Passed')
            ->assertSee('Your answer')
            ->assertDontSee('Correct answer')
            ->assertDontSee('Explanation')
            ->assertDontSee('Retry Quiz');

        // Attempt #3 blocked (max_attempts = 2 exhausted by 1 expired + 1 evaluated)
        $this->post(route('training.my-courses.quizzes.start', [$course, $quiz]))
            ->assertRedirect(route('training.my-courses.quizzes.show', [$course, $quiz]))
            ->assertSessionHas('error');
    }

    public function test_flow_10_draft_published_visibility_and_seeder_order_defect(): void
    {
        $trainee = $this->createTrainee();

        // Draft course with published module/lesson/quiz
        [$draftCourse, $dm, [$dl]] = $this->createPublishedCourseWithLessons('hidden-course', 'Hidden Course', ['dl']);
        $dq = $this->createValidChapterQuiz($draftCourse, $dm, $dl);
        $draftCourse->update(['status' => TrainingCourse::STATUS_DRAFT, 'published_at' => null]);
        TrainingEnrollment::create(['user_id' => $trainee->id, 'training_course_id' => $draftCourse->id, 'status' => TrainingEnrollment::STATUS_ACTIVE]);
        app(TrainingProgressService::class)->markLessonComplete($trainee, $draftCourse, $dl);

        $this->actingAs($trainee)->get(route('training.quizzes.index'))->assertOk()->assertDontSee('Hidden Course');
        $this->get(route('training.my-courses.show', $draftCourse))->assertForbidden();
        $this->get(route('training.my-courses.quizzes.show', [$draftCourse, $dq]))->assertForbidden();

        // Published course with draft module
        [$course, $draftModule, [$modLesson]] = $this->createPublishedCourseWithLessons('vis-course', 'Vis Course', ['mod-lesson']);
        $modQuiz = $this->createValidChapterQuiz($course, $draftModule, $modLesson);
        $draftModule->update(['status' => TrainingModule::STATUS_DRAFT, 'published_at' => null]);
        TrainingEnrollment::create(['user_id' => $trainee->id, 'training_course_id' => $course->id, 'status' => TrainingEnrollment::STATUS_ACTIVE]);
        app(TrainingProgressService::class)->markLessonComplete($trainee, $course, $modLesson);

        $this->get(route('training.my-courses.lesson', [$course, $modLesson]))->assertNotFound();
        $this->get(route('training.my-courses.quizzes.show', [$course, $modQuiz]))->assertNotFound();

        // Published course + module + draft lesson + published quiz
        $draftModule->update(['status' => TrainingModule::STATUS_PUBLISHED, 'published_at' => now()]);
        $modLesson->update(['status' => TrainingLesson::STATUS_DRAFT, 'published_at' => null]);
        $this->get(route('training.my-courses.lesson', [$course, $modLesson]))->assertNotFound();
        $this->get(route('training.my-courses.quizzes.show', [$course, $modQuiz]))->assertNotFound();

        // Published course + module + lesson + draft quiz
        $modLesson->update(['status' => TrainingLesson::STATUS_PUBLISHED, 'published_at' => now()]);
        $modQuiz->update(['status' => TrainingQuiz::STATUS_DRAFT, 'published_at' => null]);
        $this->get(route('training.my-courses.lesson', [$course, $modLesson]))->assertOk()->assertDontSee('Take Quiz');
        $this->get(route('training.my-courses.quizzes.show', [$course, $modQuiz]))->assertNotFound();

        // FIX #6: /training/my-progress excludes legacy/non-chapter and draft-lesson quizzes from available count
        TrainingQuiz::create([
            'training_course_id' => $course->id,
            'title' => 'Legacy Non-Chapter Quiz',
            'slug' => 'legacy-non-chapter-quiz',
            'is_chapter_quiz' => false,
            'status' => TrainingQuiz::STATUS_PUBLISHED,
        ]);
        $this->get(route('training.my-progress'))
            ->assertOk()
            ->assertSee('0 available');

        // FIX #5: When full curriculum publishes the 2 PHP intro lessons, re-running seeder promotes their valid draft chapter quizzes
        $this->seed(TrainingCourseSeeder::class);
        $this->seed(TrainingCurriculumSeeder::class);
        $this->seed(PhpCourseContentSeeder::class);
        $this->seed(\Database\Seeders\TrainingFullCurriculumSeeder::class);

        $phpLesson = TrainingLesson::where('slug', 'what-is-php-and-how-it-works')->firstOrFail();
        $phpQuiz = TrainingQuiz::where('training_lesson_id', $phpLesson->id)->firstOrFail();
        $this->assertTrue($phpLesson->isPublished());
        $this->assertSame(TrainingQuiz::STATUS_PUBLISHED, $phpQuiz->status);
        $this->assertNotNull($phpQuiz->published_at);

        $phpSyntaxLesson = TrainingLesson::where('slug', 'php-syntax-tags-and-first-script')->firstOrFail();
        $phpSyntaxQuiz = TrainingQuiz::where('training_lesson_id', $phpSyntaxLesson->id)->firstOrFail();
        $this->assertTrue($phpSyntaxLesson->isPublished());
        $this->assertSame(TrainingQuiz::STATUS_PUBLISHED, $phpSyntaxQuiz->status);

        // Draft module lesson quiz remains draft
        $draftPhpLesson = TrainingLesson::where('slug', 'variables-constants-and-scalar-types')->firstOrFail();
        $draftPhpQuiz = TrainingQuiz::where('training_lesson_id', $draftPhpLesson->id)->firstOrFail();
        $this->assertFalse($draftPhpLesson->isPublished());
        $this->assertSame(TrainingQuiz::STATUS_DRAFT, $draftPhpQuiz->status);
    }

    public function test_flow_11_future_admin_added_course_module_lesson_full_e2e_quiz_lifecycle(): void
    {
        $admin = $this->createAdmin();
        $trainee = $this->createTrainee('future@example.com');

        // 1. Admin creates course, module, lesson (draft first)
        $this->actingAs($admin);
        $this->post(route('admin.training.courses.store'), [
            'title' => 'Docker Essentials',
            'slug' => 'docker-essentials',
            'technology' => 'Docker',
            'difficulty' => 'Intermediate',
            'status' => TrainingCourse::STATUS_DRAFT,
        ])->assertRedirect();
        $course = TrainingCourse::where('slug', 'docker-essentials')->firstOrFail();

        $this->post(route('admin.training.courses.modules.store', $course), [
            'title' => 'Containers',
            'slug' => 'containers',
            'status' => TrainingModule::STATUS_DRAFT,
        ])->assertRedirect();
        $module = TrainingModule::where('slug', 'containers')->firstOrFail();

        $excerpt = 'Containers package an application together with its runtime dependencies for predictable deployment.';
        $this->post(route('admin.training.courses.modules.lessons.store', [$course, $module]), [
            'title' => 'Images vs Containers',
            'slug' => 'images-vs-containers',
            'lesson_type' => 'article',
            'content_blocks' => json_encode([
                ['type' => 'paragraph', 'text' => $excerpt],
            ]),
            'status' => TrainingLesson::STATUS_DRAFT,
        ])->assertRedirect();
        $lesson = TrainingLesson::where('slug', 'images-vs-containers')->firstOrFail();

        // 2. Admin creates draft chapter quiz and authors 5 grounded MCQs
        $this->post(route('admin.training.quizzes.chapters.store', [$course, $module, $lesson]))->assertRedirect();
        $quiz = TrainingQuiz::where('training_lesson_id', $lesson->id)->firstOrFail();

        for ($i = 1; $i <= 5; $i++) {
            $this->post(route('admin.training.quizzes.questions.store', $quiz), [
                'question_type' => 'single_choice',
                'question_text' => "Docker question {$i}: what do containers package?",
                'explanation' => "This explanation confirms option B directly reflects how Docker question {$i} works.",
                'source_excerpt' => $excerpt,
                'marks' => 1,
                'correct_option' => '1',
                'options' => [
                    ['key' => '0', 'option_text' => "Hardware drivers only {$i}"],
                    ['key' => '1', 'option_text' => "Application and runtime dependencies {$i}"],
                    ['key' => '2', 'option_text' => "Only the host kernel {$i}"],
                ],
            ])->assertRedirect();
        }

        // 3. Publish quiz, lesson, module, course and enroll trainee
        $this->patch(route('admin.training.quizzes.toggle-publish', $quiz))->assertRedirect();
        $this->patch(route('admin.training.courses.modules.lessons.toggle-publish', [$course, $module, $lesson]))->assertRedirect();
        $this->patch(route('admin.training.courses.modules.toggle-publish', [$course, $module]))->assertRedirect();
        $this->patch(route('admin.training.courses.toggle-publish', $course))->assertRedirect();

        $this->post(route('admin.training.enrollments.store'), [
            'user_id' => $trainee->id,
            'course_ids' => [$course->id],
        ])->assertRedirect();

        // 4. Trainee marks read, unlocks, takes, submits, passes, reviews, retries
        $this->actingAs($trainee)->post(route('training.my-courses.lesson.complete', [$course, $lesson]))->assertRedirect();
        $this->get(route('training.my-courses.lesson', [$course, $lesson]))->assertOk()->assertSee('Take Quiz');
        $this->post(route('training.my-courses.quizzes.start', [$course, $quiz]))->assertRedirect();
        $attempt = TrainingQuizAttempt::where('user_id', $trainee->id)->firstOrFail();

        $quiz->load('questions.options');
        $answers = $quiz->questions->values()->mapWithKeys(fn ($q, $idx) => [
            $q->id => ['option_id' => $q->options->firstWhere('is_correct', $idx < 4)->id],
        ])->all();

        $this->post(route('training.my-courses.quizzes.submit', [$course, $quiz, $attempt]), ['answers' => $answers])
            ->assertRedirect(route('training.my-courses.quizzes.result', [$course, $quiz, $attempt]));

        $this->get(route('training.my-courses.quizzes.result', [$course, $quiz, $attempt]))
            ->assertOk()
            ->assertSee('Passed')
            ->assertSee('4')
            ->assertSee('80.0%')
            ->assertSee('Retry Quiz');
    }
}
