<?php

namespace App\Http\Controllers\Trainee;

use App\Http\Controllers\Controller;
use App\Models\TrainingCourse;
use App\Models\TrainingEnrollment;
use App\Models\TrainingLesson;
use App\Models\TrainingLessonProgress;
use App\Models\TrainingQuiz;
use App\Models\TrainingQuizAnswer;
use App\Models\TrainingQuizAttempt;
use App\Models\User;
use App\Services\TrainingChapterQuizService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class QuizController extends Controller
{
    public function __construct(private TrainingChapterQuizService $chapterQuizService) {}

    protected function authorizeQuizAccess(User $user, TrainingCourse $course, TrainingQuiz $quiz): TrainingLesson
    {
        abort_unless($course->isPublished(), 403, 'This course is not available.');

        $enrollment = TrainingEnrollment::query()
            ->visibleToTrainee()
            ->where('user_id', $user->id)
            ->where('training_course_id', $course->id)
            ->exists();

        abort_unless($enrollment, 403, 'You are not enrolled in this course.');

        $quiz->load(['lesson.module', 'questions.options']);
        $lesson = $quiz->lesson;
        abort_unless(
            $quiz->isPublished()
            && (int) $quiz->training_course_id === (int) $course->id
            && $lesson !== null
            && $lesson->isPublished()
            && $lesson->module?->isPublished()
            && (int) $lesson->module->training_course_id === (int) $course->id
            && $this->chapterQuizService->hasValidQuestionSet($quiz, ! $this->chapterQuizService->hasAttempts($quiz)),
            404
        );

        $isRead = TrainingLessonProgress::query()
            ->where('user_id', $user->id)
            ->where('training_lesson_id', $lesson->id)
            ->whereNotNull('completed_at')
            ->exists();

        abort_unless($isRead, 403, 'Mark this chapter as read before taking its quiz.');

        return $lesson;
    }

    public function index(Request $request): View
    {
        $user = $request->user();
        $enrolledCourseIds = TrainingEnrollment::query()
            ->visibleToTrainee()
            ->where('user_id', $user->id)
            ->whereHas('course', fn ($query) => $query->published())
            ->pluck('training_course_id');

        $courses = TrainingCourse::query()
            ->published()
            ->whereIn('id', $enrolledCourseIds)
            ->with(['publishedModules.publishedLessons'])
            ->orderBy('sort_order')
            ->orderBy('title')
            ->get();

        $this->decorateCourseQuizState($courses, $user);

        return view('trainee.quizzes.index', compact('courses'));
    }

    public function course(Request $request, TrainingCourse $course): View
    {
        $this->authorizeCourseAccess($request->user(), $course);
        $course->load(['publishedModules.publishedLessons']);
        $courses = collect([$course]);
        $this->decorateCourseQuizState($courses, $request->user());

        return view('trainee.quizzes.course', compact('course'));
    }

    protected function authorizeCourseAccess(User $user, TrainingCourse $course): void
    {
        abort_unless($course->isPublished(), 404);

        $enrollment = TrainingEnrollment::query()
            ->visibleToTrainee()
            ->where('user_id', $user->id)
            ->where('training_course_id', $course->id)
            ->exists();

        abort_unless($enrollment, 404);
    }

    private function decorateCourseQuizState($courses, User $user): void
    {
        if ($courses->isEmpty()) {
            return;
        }

        $courseIds = $courses->pluck('id');
        $quizzes = TrainingQuiz::query()
            ->chapterBased()
            ->published()
            ->whereIn('training_course_id', $courseIds)
            ->with(['lesson.module', 'questions.options'])
            ->orderBy('training_course_id')
            ->orderBy('sort_order')
            ->get();
        $quizzesByLesson = $quizzes->groupBy('training_lesson_id');
        $completedLessonIds = TrainingLessonProgress::query()
            ->where('user_id', $user->id)
            ->whereNotNull('completed_at')
            ->pluck('training_lesson_id')
            ->map(fn ($id) => (int) $id);

        $validQuizzes = $quizzes->filter(function (TrainingQuiz $quiz) use ($courses) {
            $course = $courses->firstWhere('id', $quiz->training_course_id);
            $lesson = $quiz->lesson;

            return $course !== null
                && $lesson !== null
                && $this->chapterQuizService->isAvailable($quiz);
        });

        $attemptsByQuiz = TrainingQuizAttempt::query()
            ->where('user_id', $user->id)
            ->whereIn('training_quiz_id', $validQuizzes->pluck('id'))
            ->orderByDesc('attempt_number')
            ->get()
            ->groupBy('training_quiz_id');
        $completedQuizIds = TrainingQuizAttempt::query()
            ->where('user_id', $user->id)
            ->whereIn('training_quiz_id', $validQuizzes->pluck('id'))
            ->whereNotNull('submitted_at')
            ->distinct()
            ->pluck('training_quiz_id')
            ->map(fn ($id) => (int) $id);

        $validQuizzes->each(function (TrainingQuiz $quiz) use ($completedLessonIds, $attemptsByQuiz, $completedQuizIds) {
            $quiz->is_available = $completedLessonIds->contains((int) $quiz->training_lesson_id);
            $quiz->attempt_history = $attemptsByQuiz->get($quiz->id, collect());
            $quiz->is_completed = $completedQuizIds->contains((int) $quiz->id);
            $quiz->questions_count = $quiz->questions->count();
        });

        $courses->each(function (TrainingCourse $course) use ($quizzesByLesson, $validQuizzes) {
            $courseQuizzes = $course->publishedModules
                ->flatMap(fn ($module) => $module->publishedLessons)
                ->map(function (TrainingLesson $lesson) use ($course, $quizzesByLesson, $validQuizzes) {
                    return $quizzesByLesson->get($lesson->id, collect())
                        ->first(fn (TrainingQuiz $quiz) => (int) $quiz->training_course_id === (int) $course->id
                            && $validQuizzes->contains('id', $quiz->id));
                })
                ->filter()
                ->values();

            $totalChapters = $course->publishedModules->sum(fn ($module) => $module->publishedLessons->count());
            $completedCount = $courseQuizzes->where('is_completed', true)->count();
            $availableCount = $courseQuizzes->count();
            $course->setRelation('chapterQuizzes', $courseQuizzes);
            $course->setAttribute('total_chapters', $totalChapters);
            $course->setAttribute('available_quizzes', $availableCount);
            $course->setAttribute('completed_quizzes', $completedCount);
            $course->setAttribute(
                'quiz_progress_percentage',
                $availableCount > 0 ? (int) round(($completedCount / $availableCount) * 100) : 0
            );
        });
    }

    public function show(Request $request, TrainingCourse $course, TrainingQuiz $quiz): View
    {
        $this->authorizeQuizAccess($request->user(), $course, $quiz);
        $quiz->load('lesson.module')->loadCount('questions');

        $attempts = TrainingQuizAttempt::query()
            ->where('training_quiz_id', $quiz->id)
            ->where('user_id', $request->user()->id)
            ->orderByDesc('attempt_number')
            ->get();

        $activeAttempt = $attempts->firstWhere('status', TrainingQuizAttempt::STATUS_IN_PROGRESS);
        if ($activeAttempt && $activeAttempt->isExpired()) {
            $this->expireAttempt($activeAttempt);
            $activeAttempt = null;
        }

        $canStartNewAttempt = $quiz->max_attempts === 0 || $attempts->count() < $quiz->max_attempts;

        return view('trainee.quizzes.show', compact('course', 'quiz', 'attempts', 'activeAttempt', 'canStartNewAttempt'));
    }

    public function start(Request $request, TrainingCourse $course, TrainingQuiz $quiz): RedirectResponse
    {
        $this->authorizeQuizAccess($request->user(), $course, $quiz);
        $quiz->load('questions');

        if ($quiz->questions->isEmpty()) {
            return back()->with('error', 'This chapter quiz is not ready yet.');
        }

        $attempt = DB::transaction(function () use ($request, $quiz) {
            TrainingQuiz::query()
                ->whereKey($quiz->id)
                ->lockForUpdate()
                ->firstOrFail();

            $attempts = TrainingQuizAttempt::query()
                ->where('training_quiz_id', $quiz->id)
                ->where('user_id', $request->user()->id)
                ->lockForUpdate()
                ->get();

            $activeAttempt = $attempts->firstWhere('status', TrainingQuizAttempt::STATUS_IN_PROGRESS);
            if ($activeAttempt && $activeAttempt->isExpired()) {
                $this->expireAttempt($activeAttempt);
                $activeAttempt = null;
            }
            if ($activeAttempt) {
                return $activeAttempt;
            }

            if ($quiz->max_attempts > 0 && $attempts->count() >= $quiz->max_attempts) {
                return null;
            }

            $questionIds = $quiz->questions->pluck('id')->values();
            if ($quiz->randomize_questions) {
                $questionIds = $questionIds->shuffle()->values();
            }

            $startedAt = now();

            return TrainingQuizAttempt::create([
                'training_quiz_id' => $quiz->id,
                'user_id' => $request->user()->id,
                'attempt_number' => ((int) $attempts->max('attempt_number')) + 1,
                'question_order' => $questionIds->all(),
                'started_at' => $startedAt,
                'expires_at' => $quiz->time_limit_minutes > 0 ? $startedAt->copy()->addMinutes($quiz->time_limit_minutes) : null,
                'status' => TrainingQuizAttempt::STATUS_IN_PROGRESS,
                'total_marks' => (int) $quiz->questions->sum('marks'),
            ]);
        });

        if ($attempt === null) {
            return redirect()
                ->route('training.my-courses.quizzes.show', [$course, $quiz])
                ->with('error', 'You have reached the maximum number of attempts for this quiz.');
        }

        return redirect()->route('training.my-courses.quizzes.attempt', [$course, $quiz, $attempt]);
    }

    public function attempt(Request $request, TrainingCourse $course, TrainingQuiz $quiz, TrainingQuizAttempt $attempt): View|RedirectResponse
    {
        $this->authorizeQuizAccess($request->user(), $course, $quiz);
        abort_unless((int) $attempt->user_id === (int) $request->user()->id
            && (int) $attempt->training_quiz_id === (int) $quiz->id, 404);

        if ($attempt->status !== TrainingQuizAttempt::STATUS_IN_PROGRESS) {
            return redirect()->route('training.my-courses.quizzes.result', [$course, $quiz, $attempt]);
        }

        if ($attempt->isExpired()) {
            $this->expireAttempt($attempt);

            return redirect()
                ->route('training.my-courses.quizzes.result', [$course, $quiz, $attempt])
                ->with('error', 'Time limit expired for this attempt.');
        }

        $quiz->load('questions.options');
        $questions = $this->orderedQuestionsForAttempt($quiz, $attempt);

        return view('trainee.quizzes.attempt', compact('course', 'quiz', 'attempt', 'questions'));
    }

    public function submit(Request $request, TrainingCourse $course, TrainingQuiz $quiz, TrainingQuizAttempt $attempt): RedirectResponse
    {
        $this->authorizeQuizAccess($request->user(), $course, $quiz);
        abort_unless((int) $attempt->user_id === (int) $request->user()->id
            && (int) $attempt->training_quiz_id === (int) $quiz->id, 404);

        if ($attempt->status !== TrainingQuizAttempt::STATUS_IN_PROGRESS) {
            return redirect()->route('training.my-courses.quizzes.result', [$course, $quiz, $attempt]);
        }

        if ($attempt->isExpired()) {
            $this->expireAttempt($attempt);

            return redirect()
                ->route('training.my-courses.quizzes.result', [$course, $quiz, $attempt])
                ->with('error', 'Time limit expired for this attempt.');
        }

        $validated = $request->validate([
            'answers' => ['nullable', 'array'],
            'answers.*.option_id' => ['nullable', 'integer'],
        ]);

        $outcome = DB::transaction(function () use ($attempt, $quiz, $validated): string {
            $lockedAttempt = TrainingQuizAttempt::query()
                ->whereKey($attempt->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($lockedAttempt->status !== TrainingQuizAttempt::STATUS_IN_PROGRESS) {
                return 'already_submitted';
            }

            if ($lockedAttempt->isExpired()) {
                $this->expireAttempt($lockedAttempt);

                return 'expired';
            }

            $this->gradeAndFinalizeAttempt($lockedAttempt, $quiz, $validated['answers'] ?? []);

            return 'submitted';
        });

        if ($outcome === 'expired') {
            return redirect()
                ->route('training.my-courses.quizzes.result', [$course, $quiz, $attempt])
                ->with('error', 'Time limit expired. Your late submission was not accepted.');
        }

        if ($outcome === 'already_submitted') {
            return redirect()->route('training.my-courses.quizzes.result', [$course, $quiz, $attempt]);
        }

        return redirect()
            ->route('training.my-courses.quizzes.result', [$course, $quiz, $attempt])
            ->with('success', 'Quiz submitted successfully.');
    }

    public function result(Request $request, TrainingCourse $course, TrainingQuiz $quiz, TrainingQuizAttempt $attempt): View|RedirectResponse
    {
        $this->authorizeQuizAccess($request->user(), $course, $quiz);
        abort_unless((int) $attempt->user_id === (int) $request->user()->id
            && (int) $attempt->training_quiz_id === (int) $quiz->id, 404);

        if ($attempt->status === TrainingQuizAttempt::STATUS_IN_PROGRESS) {
            return redirect()->route('training.my-courses.quizzes.attempt', [$course, $quiz, $attempt]);
        }

        $quiz->load('questions.options');
        $attempt->load('answers');
        $questions = $this->orderedQuestionsForAttempt($quiz, $attempt);
        $answersByQuestion = $attempt->answers->keyBy('training_question_id');
        $correctAnswers = $answersByQuestion->where('is_correct', true)->count();
        $incorrectAnswers = $questions->count() - $correctAnswers;
        $attemptHistory = TrainingQuizAttempt::query()
            ->where('training_quiz_id', $quiz->id)
            ->where('user_id', $request->user()->id)
            ->where('id', '!=', $attempt->id)
            ->orderByDesc('attempt_number')
            ->get();
        $totalAttempts = $attemptHistory->count() + 1;
        $canRetry = $quiz->max_attempts === 0 || $totalAttempts < $quiz->max_attempts;

        return view('trainee.quizzes.result', compact(
            'course',
            'quiz',
            'attempt',
            'questions',
            'answersByQuestion',
            'correctAnswers',
            'incorrectAnswers',
            'attemptHistory',
            'canRetry'
        ));
    }

    private function expireAttempt(TrainingQuizAttempt $attempt): void
    {
        $now = now();

        $attempt->update([
            'submitted_at' => $attempt->submitted_at ?? $now,
            'status' => TrainingQuizAttempt::STATUS_EXPIRED,
            'score' => 0,
            'percentage' => 0,
            'is_passed' => false,
            'evaluated_at' => $attempt->evaluated_at ?? $now,
        ]);
    }

    private function orderedQuestionsForAttempt(TrainingQuiz $quiz, TrainingQuizAttempt $attempt)
    {
        $orderedIds = collect($attempt->question_order ?? [])->map(fn ($id) => (int) $id);
        $questionsById = $quiz->questions->keyBy('id');

        return $orderedIds
            ->map(fn ($id) => $questionsById->get($id))
            ->filter()
            ->concat($quiz->questions->reject(fn ($question) => $orderedIds->contains((int) $question->id)))
            ->values();
    }

    private function gradeAndFinalizeAttempt(TrainingQuizAttempt $attempt, TrainingQuiz $quiz, array $submittedAnswers): void
    {
        $quiz->load('questions.options');

        DB::transaction(function () use ($attempt, $quiz, $submittedAnswers) {
            $score = 0;
            $questionTotal = 0;
            foreach ($quiz->questions as $question) {
                $rawOptionId = $submittedAnswers[$question->id]['option_id'] ?? null;
                $selectedOptionId = is_numeric($rawOptionId) ? (int) $rawOptionId : null;
                $selectedOption = $selectedOptionId
                    ? $question->options->firstWhere('id', $selectedOptionId)
                    : null;
                $correctOption = $question->options->firstWhere('is_correct', true);
                $isCorrect = $selectedOption !== null
                    && $correctOption !== null
                    && (int) $selectedOption->id === (int) $correctOption->id;
                $marksAwarded = $isCorrect ? (float) $question->marks : 0;

                TrainingQuizAnswer::updateOrCreate(
                    [
                        'training_quiz_attempt_id' => $attempt->id,
                        'training_question_id' => $question->id,
                    ],
                    [
                        'selected_option_ids' => $selectedOption ? [$selectedOption->id] : [],
                        'is_correct' => $isCorrect,
                        'marks_awarded' => $marksAwarded,
                        'needs_manual_review' => false,
                    ]
                );

                $score += $marksAwarded;
                $questionTotal += (int) $question->marks;
            }

            $totalMarks = (int) ($attempt->total_marks ?: $questionTotal);
            $percentage = $totalMarks > 0 ? round(($score / $totalMarks) * 100, 2) : 0;
            $now = now();

            $attempt->update([
                'submitted_at' => $now,
                'status' => TrainingQuizAttempt::STATUS_EVALUATED,
                'score' => $score,
                'total_marks' => $totalMarks,
                'percentage' => $percentage,
                'is_passed' => $score >= (float) $quiz->passing_marks,
                'evaluated_at' => $now,
            ]);
        });
    }
}
