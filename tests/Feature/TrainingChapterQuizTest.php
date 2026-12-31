<?php

namespace Tests\Feature;

use App\Models\TrainingCourse;
use App\Models\TrainingEnrollment;
use App\Models\TrainingLesson;
use App\Models\TrainingModule;
use App\Models\TrainingQuestion;
use App\Models\TrainingQuestionOption;
use App\Models\TrainingQuiz;
use App\Models\TrainingQuizAnswer;
use App\Models\TrainingQuizAttempt;
use App\Models\User;
use App\Services\TrainingChapterQuizService;
use App\Services\TrainingProgressService;
use Database\Seeders\TrainingChapterQuizSeeder;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class TrainingChapterQuizTest extends TestCase
{
    use RefreshDatabase;

    public function test_authored_bank_covers_all_thirty_nine_current_published_php_chapters(): void
    {
        $chapters = config('training_chapter_quizzes.questions.php', []);
        $chapterCount = collect($chapters)
            ->sum(fn (array $modules) => collect($modules)->sum(fn (array $questions) => 1));
        $this->assertSame(39, $chapterCount);
        $this->assertSame(195, collect($chapters)->flatten(2)->count());

        foreach ($chapters as $modules) {
            foreach ($modules as $questions) {
                $this->assertCount(5, $questions);
                foreach ($questions as $question) {
                    $this->assertCount(3, $question['options']);
                    $this->assertArrayHasKey($question['correct'], $question['options']);
                    $this->assertContains($question['correct'], ['a', 'b', 'c']);
                    $this->assertCount(3, array_unique(array_map('mb_strtolower', $question['options'])));
                    $this->assertGreaterThan(30, mb_strlen($question['explanation']));
                    $this->assertNotEmpty($question['evidence']);
                }
            }
        }

        $allQuestions = collect($chapters)->flatten(2);
        $this->assertCount(195, $allQuestions->pluck('key')->unique());
        $this->assertCount(195, $allQuestions->pluck('question')->unique());
        $this->assertCount(3, $allQuestions->pluck('correct')->unique());
    }

    public function test_authored_questions_have_three_options_one_correct_answer_and_grounded_explanations(): void
    {
        [$course, , $lesson] = $this->createCourseWithLessons();
        $this->configureQuestionBank();

        $this->seed(TrainingChapterQuizSeeder::class);

        $quiz = TrainingQuiz::query()->where('training_lesson_id', $lesson->id)->firstOrFail();
        $this->assertSame('chapter:php/php-basics/php-execution', $quiz->seeder_key);
        $this->assertSame(5, $quiz->questions()->count());

        $question = $quiz->questions()->firstOrFail();
        $options = $question->options()->orderBy('sort_order')->get();

        $this->assertSame($course->id, $question->training_course_id);
        $this->assertSame($lesson->id, $question->training_lesson_id);
        $this->assertSame('Where does PHP execute before its response reaches the browser?', $question->question_text);
        $this->assertSame(3, $options->count());
        $this->assertSame(1, $options->where('is_correct', true)->count());
        $this->assertGreaterThan(30, mb_strlen($question->explanation));
        $this->assertStringContainsString('PHP executes on the web server', $lesson->content[0]['text']);

        DB::table('training_question_options')->insert([
            'training_question_id' => $question->id,
            'seeder_key' => 'obsolete',
            'option_text' => 'Obsolete authored option',
            'is_correct' => false,
            'sort_order' => 4,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $this->seed(TrainingChapterQuizSeeder::class);

        $this->assertSame(1, TrainingQuiz::where('training_lesson_id', $lesson->id)->count());
        $this->assertSame(5, $quiz->questions()->count());
        // Existing chapter quizzes are preserved untouched on re-seed rather than overwritten or pruned.
        $this->assertSame(4, $question->options()->count());
    }

    public function test_missing_authored_question_bank_is_reported_and_skipped(): void
    {
        [$course, , $lesson] = $this->createCourseWithLessons();
        config(['training_chapter_quizzes.questions' => []]);
        Log::spy();

        $this->seed(TrainingChapterQuizSeeder::class);

        $this->assertSame(0, TrainingQuiz::where('training_course_id', $course->id)->count());
        Log::shouldHaveReceived('warning')->withArgs(
            fn (string $message) => str_contains($message, 'php/php-basics/php-execution')
                && str_contains($message, 'No authored questions')
        )->once();
    }

    public function test_chapter_with_fewer_than_five_authored_mcqs_is_skipped(): void
    {
        [$course] = $this->createCourseWithLessons();
        config(['training_chapter_quizzes.questions' => [
            'php' => [
                'php-basics' => [
                    'php-execution' => array_slice($this->fixtureQuestions(), 0, 4),
                ],
            ],
        ]]);

        $this->seed(TrainingChapterQuizSeeder::class);

        $this->assertSame(0, TrainingQuiz::where('training_course_id', $course->id)->count());
    }

    public function test_attempted_chapter_quiz_and_historical_answers_are_left_unchanged(): void
    {
        [, , $lesson] = $this->createCourseWithLessons();
        $this->configureQuestionBank();
        $this->seed(TrainingChapterQuizSeeder::class);

        $quiz = TrainingQuiz::where('training_lesson_id', $lesson->id)->firstOrFail();
        $question = $quiz->questions()->firstOrFail();
        $option = $question->options()->where('is_correct', true)->firstOrFail();
        $user = User::factory()->create();
        $attempt = TrainingQuizAttempt::create([
            'training_quiz_id' => $quiz->id,
            'user_id' => $user->id,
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
        TrainingQuizAnswer::create([
            'training_quiz_attempt_id' => $attempt->id,
            'training_question_id' => $question->id,
            'selected_option_ids' => [$option->id],
            'is_correct' => true,
            'marks_awarded' => 1,
        ]);

        $beforeQuiz = $quiz->fresh()->getAttributes();
        $beforeQuestion = $question->fresh()->getAttributes();
        $beforeOptions = $question->options()->orderBy('id')->get()->map->getAttributes()->all();
        $beforeAttempt = $attempt->fresh()->getAttributes();
        $beforeAnswers = $attempt->answers()->orderBy('id')->get()->map->getAttributes()->all();

        $changedBank = $this->fixtureQuestionBank('Changed question text for an attempted quiz.');
        config(['training_chapter_quizzes.questions' => $changedBank]);
        Log::spy();
        $this->seed(TrainingChapterQuizSeeder::class);

        $this->assertSame($beforeQuiz, $quiz->fresh()->getAttributes());
        $this->assertSame($beforeQuestion, $question->fresh()->getAttributes());
        $this->assertSame($beforeOptions, $question->options()->orderBy('id')->get()->map->getAttributes()->all());
        $this->assertSame($beforeAttempt, $attempt->fresh()->getAttributes());
        $this->assertSame($beforeAnswers, $attempt->answers()->orderBy('id')->get()->map->getAttributes()->all());
        Log::shouldHaveReceived('warning')->withArgs(
            fn (string $message) => str_contains($message, 'has attempts')
        )->once();
    }

    public function test_legacy_quiz_and_attempt_data_are_not_modified(): void
    {
        [$course, , $lesson] = $this->createCourseWithLessons();
        $this->configureQuestionBank();
        $legacyQuiz = TrainingQuiz::create([
            'training_course_id' => $course->id,
            'title' => 'Legacy assessment',
            'slug' => 'legacy-assessment',
            'is_chapter_quiz' => false,
            'status' => TrainingQuiz::STATUS_PUBLISHED,
        ]);
        $legacyQuestion = TrainingQuestion::create([
            'training_quiz_id' => $legacyQuiz->id,
            'question_type' => 'single_choice',
            'question_text' => 'Legacy question?',
            'marks' => 1,
            'sort_order' => 1,
        ]);
        $legacyOption = TrainingQuestionOption::create([
            'training_question_id' => $legacyQuestion->id,
            'option_text' => 'Legacy answer',
            'is_correct' => true,
            'sort_order' => 1,
        ]);
        $user = User::factory()->create();
        $attempt = TrainingQuizAttempt::create([
            'training_quiz_id' => $legacyQuiz->id,
            'user_id' => $user->id,
            'attempt_number' => 1,
            'question_order' => [$legacyQuestion->id],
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
            'training_question_id' => $legacyQuestion->id,
            'selected_option_ids' => [$legacyOption->id],
            'is_correct' => true,
            'marks_awarded' => 1,
        ]);

        $snapshot = [
            $legacyQuiz->fresh()->getAttributes(),
            $legacyQuestion->fresh()->getAttributes(),
            $legacyOption->fresh()->getAttributes(),
            $attempt->fresh()->getAttributes(),
            $answer->fresh()->getAttributes(),
        ];

        $this->seed(TrainingChapterQuizSeeder::class);

        $this->assertSame($snapshot, [
            $legacyQuiz->fresh()->getAttributes(),
            $legacyQuestion->fresh()->getAttributes(),
            $legacyOption->fresh()->getAttributes(),
            $attempt->fresh()->getAttributes(),
            $answer->fresh()->getAttributes(),
        ]);
        $this->assertSame(1, TrainingQuiz::where('training_lesson_id', $lesson->id)->count());
    }

    public function test_future_course_uses_same_stable_bank_structure_without_core_changes(): void
    {
        [$course, $module, $lesson] = $this->createCourseWithLessons(
            'future-course',
            'Future Course',
            'future-module',
            'future-lesson'
        );
        $bank = [
            'future-course' => [
                'future-module' => [
                    'future-lesson' => $this->fixtureQuestions(),
                ],
            ],
        ];
        config(['training_chapter_quizzes.questions' => $bank]);

        $this->seed(TrainingChapterQuizSeeder::class);

        $quiz = TrainingQuiz::where('training_lesson_id', $lesson->id)->firstOrFail();
        $this->assertSame($course->id, $quiz->training_course_id);
        $this->assertSame($module->id, $quiz->training_module_id);
        $this->assertSame(5, $quiz->questions()->count());
    }

    public function test_database_unique_constraints_reject_duplicate_question_and_option_seed_keys(): void
    {
        [, , $lesson] = $this->createCourseWithLessons();
        $this->configureQuestionBank();
        $this->seed(TrainingChapterQuizSeeder::class);

        $quiz = TrainingQuiz::where('training_lesson_id', $lesson->id)->firstOrFail();
        $question = $quiz->questions()->firstOrFail();
        $option = $question->options()->firstOrFail();

        try {
            DB::table('training_quizzes')->insert([
                'training_course_id' => $quiz->training_course_id,
                'title' => 'Duplicate quiz identity',
                'slug' => 'different-slug',
                'seeder_key' => $quiz->seeder_key,
            ]);
            $this->fail('The quiz seed key unique constraint was not enforced.');
        } catch (QueryException) {
            $this->assertSame(1, TrainingQuiz::where('seeder_key', $quiz->seeder_key)->count());
        }

        try {
            DB::table('training_questions')->insert([
                'training_quiz_id' => $quiz->id,
                'seeder_key' => $question->seeder_key,
                'question_type' => 'single_choice',
                'question_text' => 'Duplicate identity',
                'marks' => 1,
                'sort_order' => 99,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
            $this->fail('The question seed key unique constraint was not enforced.');
        } catch (QueryException) {
            $this->assertSame(1, $quiz->questions()->where('seeder_key', $question->seeder_key)->count());
        }

        try {
            DB::table('training_question_options')->insert([
                'training_question_id' => $question->id,
                'seeder_key' => $option->seeder_key,
                'option_text' => 'Duplicate identity',
                'is_correct' => false,
                'sort_order' => 99,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
            $this->fail('The option seed key unique constraint was not enforced.');
        } catch (QueryException) {
            $this->assertSame(1, $question->options()->where('seeder_key', $option->seeder_key)->count());
        }
    }

    public function test_read_chapter_quiz_submission_review_and_retry_flow(): void
    {
        $user = User::factory()->create();
        $traineeRole = Role::firstOrCreate(['name' => 'Trainee', 'guard_name' => 'web']);
        $user->assignRole($traineeRole);

        [$course, , $lesson, $nextLesson] = $this->createCourseWithLessons();
        [$notEnrolledCourse] = $this->createCourseWithLessons(
            'not-enrolled',
            'Not Enrolled',
            'unassigned-module',
            'unassigned-lesson'
        );
        TrainingEnrollment::create([
            'user_id' => $user->id,
            'training_course_id' => $course->id,
            'status' => TrainingEnrollment::STATUS_ACTIVE,
        ]);
        $nextLesson->update(['status' => TrainingLesson::STATUS_PUBLISHED]);
        $this->configureQuestionBank();
        $this->seed(TrainingChapterQuizSeeder::class);
        $quiz = TrainingQuiz::where('training_lesson_id', $lesson->id)->firstOrFail();
        $this->assertTrue(app(TrainingChapterQuizService::class)->hasValidQuestionSet($quiz));

        $this->actingAs($user)
            ->get(route('training.quizzes.index'))
            ->assertOk()
            ->assertSee($course->title)
            ->assertSee('2 chapters')
            ->assertSee('1 quiz')
            ->assertSee('0 of 1 completed')
            ->assertDontSee($notEnrolledCourse->title);

        $this->get(route('training.quizzes.course', $notEnrolledCourse))
            ->assertNotFound();

        $this->get(route('training.quizzes.course', $course))
            ->assertOk()
            ->assertSee('Chapter 1 Quiz locked until read');

        $this->actingAs($user)
            ->get(route('training.my-courses.quizzes.show', [$course, $quiz]))
            ->assertForbidden();

        $this->post(route('training.my-courses.lesson.complete', [$course, $lesson]))
            ->assertRedirect(route('training.my-courses.lesson', [$course, $lesson]));

        $this->get(route('training.my-courses.lesson', [$course, $lesson]))
            ->assertOk()
            ->assertSee('Take Quiz')
            ->assertSee('Next Chapter');

        $this->get(route('training.quizzes.course', $course))
            ->assertOk()
            ->assertSee('Chapter 1 Quiz')
            ->assertSee('Chapter 2 Quiz unavailable');

        $this->get(route('training.my-courses.quizzes.show', [$course, $quiz]))
            ->assertOk()
            ->assertSee('Unlimited attempts');

        $this->post(route('training.my-courses.quizzes.start', [$course, $quiz]))
            ->assertRedirect();
        $firstAttempt = TrainingQuizAttempt::query()->where('user_id', $user->id)->firstOrFail();
        $quiz->load('questions.options');
        $question = $quiz->questions->first();

        $this->get(route('training.my-courses.quizzes.attempt', [$course, $quiz, $firstAttempt]))
            ->assertOk()
            ->assertSee($question->question_text);

        $allCorrectAnswers = $quiz->questions->mapWithKeys(fn ($item) => [
            $item->id => ['option_id' => $item->options->firstWhere('is_correct', true)->id],
        ])->all();
        $this->post(
            route('training.my-courses.quizzes.submit', [$course, $quiz, $firstAttempt]),
            ['answers' => $allCorrectAnswers]
        )->assertRedirect(route('training.my-courses.quizzes.result', [$course, $quiz, $firstAttempt]));

        $this->get(route('training.my-courses.quizzes.result', [$course, $quiz, $firstAttempt]))
            ->assertOk()
            ->assertSee('Total Score')
            ->assertSee('Passed')
            ->assertSee('Your answer')
            ->assertSee('Correct answer')
            ->assertSee('Explanation')
            ->assertSee('Retry Quiz');

        $this->post(route('training.my-courses.quizzes.start', [$course, $quiz]))->assertRedirect();
        $secondAttempt = TrainingQuizAttempt::query()
            ->where('user_id', $user->id)
            ->where('attempt_number', 2)
            ->firstOrFail();
        $wrongOption = $question->options()->where('is_correct', false)->firstOrFail();

        $this->post(
            route('training.my-courses.quizzes.submit', [$course, $quiz, $secondAttempt]),
            ['answers' => [$question->id => ['option_id' => $wrongOption->id]]]
        )->assertRedirect();

        $this->get(route('training.my-courses.quizzes.result', [$course, $quiz, $secondAttempt]))
            ->assertOk()
            ->assertSee('Not Passed')
            ->assertSee('Your answer')
            ->assertSee('Correct answer')
            ->assertSee('Previous Attempts')
            ->assertSee('#1');

        $this->get(route('training.quizzes.index'))
            ->assertOk()
            ->assertSee('1 of 1 completed');

        $this->assertSame(50, app(TrainingProgressService::class)
            ->courseProgress($user, $course)['percentage']);
    }

    public function test_admin_authored_chapter_quiz_without_seeder_keys_appears_after_reading_the_lesson(): void
    {
        $user = User::factory()->create();
        $traineeRole = Role::firstOrCreate(['name' => 'Trainee', 'guard_name' => 'web']);
        $user->assignRole($traineeRole);
        [$course, $module, $lesson] = $this->createCourseWithLessons();
        TrainingEnrollment::create([
            'user_id' => $user->id,
            'training_course_id' => $course->id,
            'status' => TrainingEnrollment::STATUS_ACTIVE,
        ]);

        $quiz = TrainingQuiz::create([
            'training_course_id' => $course->id,
            'training_module_id' => $module->id,
            'training_lesson_id' => $lesson->id,
            'is_chapter_quiz' => true,
            'title' => $lesson->title.' Quiz',
            'slug' => 'admin-authored-'.$lesson->slug.'-quiz',
            'status' => TrainingQuiz::STATUS_PUBLISHED,
            'total_marks' => 5,
            'passing_marks' => 3,
            'max_attempts' => 0,
        ]);

        foreach (range(1, 5) as $number) {
            $question = TrainingQuestion::create([
                'training_quiz_id' => $quiz->id,
                'training_course_id' => $course->id,
                'training_lesson_id' => $lesson->id,
                'question_type' => 'single_choice',
                'question_text' => "Chapter question {$number}: where does PHP execute?",
                'explanation' => 'The lesson states that PHP executes on the web server before the response reaches the browser.',
                'source_excerpt' => 'PHP executes on the web server before the response reaches the browser.',
                'marks' => 1,
                'sort_order' => $number,
            ]);

            $question->options()->createMany([
                ['option_text' => 'On the web server before the response reaches the browser.', 'is_correct' => true, 'sort_order' => 1],
                ['option_text' => 'Inside the browser after the response arrives.', 'is_correct' => false, 'sort_order' => 2],
                ['option_text' => 'Only in the database engine.', 'is_correct' => false, 'sort_order' => 3],
            ]);
        }

        $this->assertNull($quiz->seeder_key);
        $this->assertTrue(app(TrainingChapterQuizService::class)->hasValidQuestionSet($quiz));
        $this->actingAs($user)
            ->get(route('training.my-courses.lesson', [$course, $lesson]))
            ->assertOk()
            ->assertSee('Mark as Read')
            ->assertDontSee('Take Quiz');
        $this->get(route('training.my-courses.quizzes.show', [$course, $quiz]))
            ->assertForbidden();

        $this->post(route('training.my-courses.lesson.complete', [$course, $lesson]))
            ->assertRedirect(route('training.my-courses.lesson', [$course, $lesson]));
        $this->get(route('training.my-courses.lesson', [$course, $lesson]))
            ->assertOk()
            ->assertSee('Take Quiz');
        $this->get(route('training.my-courses.quizzes.show', [$course, $quiz]))
            ->assertOk();
    }

    private function configureQuestionBank(): void
    {
        config(['training_chapter_quizzes.questions' => $this->fixtureQuestionBank()]);
    }

    private function fixtureQuestionBank(?string $questionText = null): array
    {
        return [
            'php' => [
                'php-basics' => [
                    'php-execution' => $this->fixtureQuestions($questionText),
                ],
            ],
        ];
    }

    private function fixtureQuestions(?string $questionText = null): array
    {
        $questions = [
            [
                'key' => 'server-execution',
                'question' => 'Where does PHP execute before its response reaches the browser?',
                'options' => [
                    'a' => 'On the web server, which sends the rendered response to the browser.',
                    'b' => 'Inside the browser, which sends the PHP source back to the server.',
                    'c' => 'Only in the database, which returns the finished HTML page.',
                ],
                'correct' => 'a',
                'explanation' => 'PHP is a server-side language: its runtime executes the script and sends a rendered response to the browser.',
                'evidence' => 'PHP executes on the web server before the response reaches the browser.',
            ],
            [
                'key' => 'runtime-interpreter',
                'question' => 'Which component receives the request from the web server in this chapter’s flow?',
                'options' => [
                    'a' => 'The PHP 8 runtime.',
                    'b' => 'The browser’s CSS engine.',
                    'c' => 'The database schema migrator.',
                ],
                'correct' => 'a',
                'explanation' => 'The chapter explains that the web server passes the request to the PHP runtime, which executes the script.',
                'evidence' => 'The server runs the PHP interpreter.',
            ],
            [
                'key' => 'browser-response',
                'question' => 'What does the browser receive after the PHP script emits its response?',
                'options' => [
                    'a' => 'Generated HTML.',
                    'b' => 'The server-side PHP-FPM process.',
                    'c' => 'The original PHP source file.',
                ],
                'correct' => 'a',
                'explanation' => 'The lesson states that the browser receives generated output rather than executing the PHP source itself.',
                'evidence' => 'The browser receives generated HTML.',
            ],
            [
                'key' => 'php-server-side-language',
                'question' => 'How does the lesson classify PHP in its explanation?',
                'options' => [
                    'a' => 'As a server-side scripting language.',
                    'b' => 'As a browser-only stylesheet language.',
                    'c' => 'As a relational database engine.',
                ],
                'correct' => 'a',
                'explanation' => 'The chapter describes PHP as a server-side scripting language for web development and CLI automation.',
                'evidence' => 'PHP executes on the web server',
            ],
            [
                'key' => 'response-generated-server',
                'question' => 'Where is the response generated before it is sent to the browser?',
                'options' => [
                    'a' => 'By the PHP script executing on the server.',
                    'b' => 'By the browser compiling PHP tags locally.',
                    'c' => 'By the database converting PHP into a web server.',
                ],
                'correct' => 'a',
                'explanation' => 'The chapter’s request flow has PHP execute the script and emit an HTTP response from the server.',
                'evidence' => 'PHP executes on the web server before the response reaches the browser.',
            ],
        ];

        if ($questionText !== null) {
            $questions[0]['question'] = $questionText;
        }

        return $questions;
    }

    /**
     * @return array{TrainingCourse, TrainingModule, TrainingLesson, TrainingLesson}
     */
    private function createCourseWithLessons(
        string $courseSlug = 'php',
        string $courseTitle = 'PHP',
        string $moduleSlug = 'php-basics',
        string $lessonSlug = 'php-execution'
    ): array {
        $course = TrainingCourse::create([
            'title' => $courseTitle,
            'slug' => $courseSlug,
            'technology' => $courseTitle,
            'difficulty' => 'Beginner',
            'status' => TrainingCourse::STATUS_PUBLISHED,
            'published_at' => now(),
        ]);
        $module = TrainingModule::create([
            'training_course_id' => $course->id,
            'title' => 'PHP Basics',
            'slug' => $moduleSlug,
            'status' => TrainingModule::STATUS_PUBLISHED,
            'published_at' => now(),
        ]);
        $lesson = TrainingLesson::create([
            'training_module_id' => $module->id,
            'title' => 'PHP Execution',
            'slug' => $lessonSlug,
            'short_description' => 'Learn how PHP runs on the server and returns output.',
            'content' => [
                ['type' => 'paragraph', 'text' => 'PHP executes on the web server before the response reaches the browser.'],
                ['type' => 'bullet_list', 'items' => [
                    'The server runs the PHP interpreter.',
                    'The browser receives generated HTML.',
                ]],
            ],
            'status' => TrainingLesson::STATUS_PUBLISHED,
            'published_at' => now(),
        ]);
        $nextLesson = TrainingLesson::create([
            'training_module_id' => $module->id,
            'title' => 'PHP Output',
            'slug' => 'php-output',
            'short_description' => 'Learn how PHP sends output to the browser.',
            'content' => [
                ['type' => 'paragraph', 'text' => 'The echo construct writes output into the generated response.'],
            ],
            'sort_order' => 2,
            'status' => TrainingLesson::STATUS_DRAFT,
            'published_at' => now(),
        ]);

        return [$course, $module, $lesson, $nextLesson];
    }

    public function test_phase_one_javascript_dynamic_bank_is_auto_discovered_and_valid(): void
    {
        $service = app(TrainingChapterQuizService::class);
        $bank = $service->loadQuestionBank();
        $jsBank = $bank['javascript'] ?? [];

        $expectedChapters = [
            'js-dom-and-events' => [
                'js-dom-selecting-and-updating' => 5,
                'js-events-and-delegation' => 7,
                'js-forms-and-live-validation' => 5,
                'js-document-fragments-and-rendering' => 5,
            ],
            'js-es6-modules-and-patterns' => [
                'js-es-modules' => 5,
                'js-map-and-set' => 5,
                'js-error-handling-and-custom-errors' => 5,
                'js-iterators-and-generators' => 5,
            ],
        ];

        $totalPhaseOneQuestions = 0;
        $correctLetters = [];
        $allKeys = [];
        $allTexts = [];

        foreach ($expectedChapters as $moduleSlug => $chapters) {
            foreach ($chapters as $lessonSlug => $expectedCount) {
                $questions = $jsBank[$moduleSlug][$lessonSlug] ?? [];
                $this->assertCount($expectedCount, $questions, "Unexpected count for {$moduleSlug}/{$lessonSlug}");
                $totalPhaseOneQuestions += count($questions);

                foreach ($questions as $question) {
                    $this->assertCount(3, $question['options']);
                    $this->assertCount(3, array_unique(array_map('mb_strtolower', $question['options'])));
                    $this->assertArrayHasKey($question['correct'], $question['options']);
                    $this->assertGreaterThanOrEqual(30, mb_strlen(trim($question['explanation'])));
                    $this->assertGreaterThanOrEqual(12, mb_strlen(trim($question['evidence'])));
                    $correctLetters[] = $question['correct'];
                    $allKeys[] = $question['key'];
                    $allTexts[] = mb_strtolower(trim($question['question']));
                }
            }
        }

        $this->assertSame(42, $totalPhaseOneQuestions);
        $this->assertCount(42, array_unique($allKeys));
        $this->assertCount(42, array_unique($allTexts));
        $this->assertCount(3, array_unique($correctLetters));
    }

    public function test_seeder_persists_source_excerpt_uses_ceil_half_passing_and_supports_seven_mcqs(): void
    {
        [$course, $module, $lesson] = $this->createCourseWithLessons('javascript', 'JavaScript', 'js-dom-and-events', 'js-events-and-delegation');
        $lesson->update([
            'short_description' => 'Understand event bubbling, preventDefault(), and single-listener delegation.',
            'content' => [
                ['type' => 'paragraph', 'text' => 'Attaching a separate click listener to 200 list items wastes memory and breaks when new items are added dynamically. Because DOM events bubble up, you can attach one listener to the parent container and check `event.target.closest("[data-action]")`.'],
                ['type' => 'numbered_list', 'items' => [
                    'Attach a single `click` listener to a parent list.',
                    'Call `event.preventDefault()` on forms when handling submission via JS.',
                ]],
                ['type' => 'bullet_list', 'items' => [
                    'Checking `event.target.tagName` instead of `closest()`, which fails when clicking an SVG icon inside a button.',
                    'Log `event.currentTarget` vs `event.target` to observe bubbling.',
                ]],
            ],
        ]);

        $this->seed(TrainingChapterQuizSeeder::class);

        $quiz = TrainingQuiz::query()->where('training_lesson_id', $lesson->id)->with('questions.options')->firstOrFail();
        $this->assertSame(7, $quiz->questions->count());
        $this->assertSame(7, $quiz->total_marks);
        $this->assertSame(4, $quiz->passing_marks);
        $this->assertTrue(app(TrainingChapterQuizService::class)->hasValidQuestionSet($quiz));

        foreach ($quiz->questions as $question) {
            $this->assertNotEmpty(trim((string) $question->source_excerpt));
            $this->assertTrue(app(TrainingChapterQuizService::class)->evidenceMatchesLesson($lesson, $question->source_excerpt));
        }
    }

    public function test_seeder_rejects_chapter_exceeding_max_questions_rule(): void
    {
        [$course, , $lesson] = $this->createCourseWithLessons();
        $bank = $this->fixtureQuestionBank();
        $base = $bank['php']['php-basics']['php-execution'];
        $extra = [];
        for ($i = 1; $i <= 4; $i++) {
            $copy = $base[0];
            $copy['key'] = 'extra-question-'.$i;
            $copy['question'] = 'Extra question number '.$i.'?';
            $extra[] = $copy;
        }
        $bank['php']['php-basics']['php-execution'] = array_merge($base, $extra);
        config(['training_chapter_quizzes.questions' => $bank]);

        $this->seed(TrainingChapterQuizSeeder::class);

        $this->assertDatabaseMissing('training_quizzes', [
            'training_lesson_id' => $lesson->id,
        ]);
    }

    public function test_seeder_never_overwrites_existing_chapter_quiz_or_questions(): void
    {
        [$course, , $lesson] = $this->createCourseWithLessons();
        $this->configureQuestionBank();
        $this->seed(TrainingChapterQuizSeeder::class);

        $quiz = TrainingQuiz::query()->where('training_lesson_id', $lesson->id)->firstOrFail();
        $firstQuestion = $quiz->questions()->orderBy('sort_order')->firstOrFail();
        $originalQuestionText = 'Preserved custom question wording?';
        $firstQuestion->update(['question_text' => $originalQuestionText]);
        $quiz->update(['title' => 'Preserved Quiz Title']);

        $this->seed(TrainingChapterQuizSeeder::class);

        $this->assertSame('Preserved Quiz Title', $quiz->fresh()->title);
        $this->assertSame($originalQuestionText, $firstQuestion->fresh()->question_text);
        $this->assertSame(5, $quiz->questions()->count());
    }

    public function test_phase_two_course_banks_cover_all_two_hundred_fifteen_chapters_in_loaded_bank(): void
    {
        $bank = app(TrainingChapterQuizService::class)->loadQuestionBank();
        $expectedTotals = [
            'php' => [39, 195],
            'javascript' => [36, 194],
            'vue-js' => [36, 192],
            'next-js' => [32, 166],
            'html' => [36, 182],
            'css' => [36, 188],
        ];

        $allKeys = [];
        $allQuestions = [];
        $correctLetters = [];

        foreach ($expectedTotals as $courseSlug => [$expectedChapters, $expectedQuestions]) {
            $modules = $bank[$courseSlug] ?? [];
            $chapterCount = 0;
            $questionCount = 0;

            foreach ($modules as $chapters) {
                foreach ($chapters as $questions) {
                    $chapterCount++;
                    $questionCount += count($questions);
                    $this->assertGreaterThanOrEqual(5, count($questions));
                    $this->assertLessThanOrEqual(8, count($questions));

                    foreach ($questions as $question) {
                        $this->assertCount(3, $question['options']);
                        $this->assertCount(3, array_unique(array_map('mb_strtolower', $question['options'])));
                        $this->assertArrayHasKey($question['correct'], $question['options']);
                        $this->assertGreaterThanOrEqual(30, mb_strlen(trim($question['explanation'])));
                        $this->assertGreaterThanOrEqual(12, mb_strlen(trim($question['evidence'])));
                        $allKeys[] = $courseSlug.':'.$question['key'];
                        $allQuestions[] = mb_strtolower(trim($question['question']));
                        $correctLetters[] = $question['correct'];
                    }
                }
            }

            $this->assertSame($expectedChapters, $chapterCount, "Chapter count mismatch for {$courseSlug}");
            $this->assertSame($expectedQuestions, $questionCount, "Question count mismatch for {$courseSlug}");
        }

        $this->assertCount(1117, $allKeys);
        $this->assertCount(1117, array_unique($allKeys));
        $this->assertCount(3, array_unique($correctLetters));
    }

    public function test_draft_lesson_seeds_draft_chapter_quiz_hidden_from_trainees(): void
    {
        [$course, , , $draftLesson] = $this->createCourseWithLessons('php', 'PHP', 'php-basics', 'php-execution');
        $bank = $this->fixtureQuestionBank();
        $draftQuestions = array_map(function (array $q): array {
            $q['evidence'] = 'The echo construct writes output into the generated response.';

            return $q;
        }, $bank['php']['php-basics']['php-execution']);
        config(['training_chapter_quizzes.questions' => [
            'php' => [
                'php-basics' => [
                    'php-output' => $draftQuestions,
                ],
            ],
        ]]);

        $this->seed(TrainingChapterQuizSeeder::class);

        $quiz = TrainingQuiz::query()->where('training_lesson_id', $draftLesson->id)->firstOrFail();
        $this->assertSame(TrainingQuiz::STATUS_DRAFT, $quiz->status);
        $this->assertNull($quiz->published_at);
        $this->assertSame(5, $quiz->questions()->count());
        $this->assertFalse(app(TrainingChapterQuizService::class)->isAvailable($quiz));

        $traineeRole = Role::firstOrCreate(['name' => 'Trainee', 'guard_name' => 'web']);
        $trainee = User::factory()->create(['email' => 'draft-hidden@example.com']);
        $trainee->assignRole($traineeRole);
        TrainingEnrollment::create([
            'user_id' => $trainee->id,
            'training_course_id' => $course->id,
            'status' => TrainingEnrollment::STATUS_ACTIVE,
        ]);

        $this->actingAs($trainee)
            ->get(route('training.my-courses.quizzes.show', [$course, $quiz]))
            ->assertNotFound();
    }

    public function test_trainees_only_see_and_access_quizzes_for_their_assigned_courses(): void
    {
        [$phpCourse, , $phpLesson] = $this->createCourseWithLessons('php', 'PHP', 'php-basics', 'php-execution');
        [$vueCourse, , $vueLesson] = $this->createCourseWithLessons('vue-js', 'Vue.js', 'vue-basics', 'vue-reactivity');
        $vueLesson->update([
            'short_description' => $phpLesson->short_description,
            'content' => $phpLesson->content,
        ]);

        $bank = $this->fixtureQuestionBank();
        config(['training_chapter_quizzes.questions' => [
            'php' => ['php-basics' => ['php-execution' => $bank['php']['php-basics']['php-execution']]],
            'vue-js' => ['vue-basics' => ['vue-reactivity' => array_map(function (array $q): array {
                $q['key'] = 'vue-'.$q['key'];

                return $q;
            }, $bank['php']['php-basics']['php-execution'])]],
        ]]);
        $this->seed(TrainingChapterQuizSeeder::class);

        $phpQuiz = TrainingQuiz::query()->where('training_lesson_id', $phpLesson->id)->firstOrFail();
        $vueQuiz = TrainingQuiz::query()->where('training_lesson_id', $vueLesson->id)->firstOrFail();

        $traineeRole = Role::firstOrCreate(['name' => 'Trainee', 'guard_name' => 'web']);
        $traineeA = User::factory()->create(['email' => 'php-only@example.com']);
        $traineeA->assignRole($traineeRole);
        $traineeB = User::factory()->create(['email' => 'vue-only@example.com']);
        $traineeB->assignRole($traineeRole);

        TrainingEnrollment::create([
            'user_id' => $traineeA->id,
            'training_course_id' => $phpCourse->id,
            'status' => TrainingEnrollment::STATUS_ACTIVE,
        ]);
        TrainingEnrollment::create([
            'user_id' => $traineeB->id,
            'training_course_id' => $vueCourse->id,
            'status' => TrainingEnrollment::STATUS_ACTIVE,
        ]);
        app(TrainingProgressService::class)->markLessonComplete($traineeA, $phpCourse, $phpLesson);
        app(TrainingProgressService::class)->markLessonComplete($traineeB, $vueCourse, $vueLesson);

        $this->actingAs($traineeA)
            ->get(route('training.quizzes.index'))
            ->assertOk()
            ->assertSee($phpCourse->title)
            ->assertDontSee($vueCourse->title);

        $this->actingAs($traineeA)
            ->get(route('training.my-courses.quizzes.show', [$phpCourse, $phpQuiz]))
            ->assertOk();
        $this->actingAs($traineeA)
            ->get(route('training.my-courses.quizzes.show', [$vueCourse, $vueQuiz]))
            ->assertForbidden();

        $this->actingAs($traineeB)
            ->get(route('training.quizzes.index'))
            ->assertOk()
            ->assertSee($vueCourse->title)
            ->assertDontSee($phpCourse->title);

        $this->actingAs($traineeB)
            ->get(route('training.my-courses.quizzes.show', [$vueCourse, $vueQuiz]))
            ->assertOk();
        $this->actingAs($traineeB)
            ->get(route('training.my-courses.quizzes.show', [$phpCourse, $phpQuiz]))
            ->assertForbidden();
    }
}
