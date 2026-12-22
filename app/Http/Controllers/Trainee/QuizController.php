<?php

namespace App\Http\Controllers\Trainee;

use App\Http\Controllers\Controller;
use App\Models\TrainingCourse;
use App\Models\TrainingEnrollment;
use App\Models\TrainingQuiz;
use App\Models\TrainingQuizAnswer;
use App\Models\TrainingQuizAttempt;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class QuizController extends Controller
{
    protected function authorizeQuizAccess(User $user, TrainingCourse $course, TrainingQuiz $quiz): TrainingEnrollment
    {
        abort_unless($course->isPublished(), 403, 'This course is not available.');

        $enrollment = TrainingEnrollment::query()
            ->visibleToTrainee()
            ->where('user_id', $user->id)
            ->where('training_course_id', $course->id)
            ->first();

        abort_unless($enrollment !== null, 403, 'You are not enrolled in this course.');
        abort_unless($quiz->isPublished() && (int) $quiz->training_course_id === (int) $course->id, 404);

        return $enrollment;
    }

    /**
     * List all published quizzes across the trainee's enrolled courses.
     */
    public function index(Request $request): View
    {
        $user = $request->user();

        $enrolledCourseIds = TrainingEnrollment::query()
            ->visibleToTrainee()
            ->where('user_id', $user->id)
            ->whereHas('course', fn ($q) => $q->published())
            ->pluck('training_course_id');

        $quizzes = TrainingQuiz::query()
            ->published()
            ->whereIn('training_course_id', $enrolledCourseIds)
            ->with(['course', 'module', 'lesson'])
            ->withCount('questions')
            ->orderBy('training_course_id')
            ->orderBy('sort_order')
            ->get();

        $attemptsByQuiz = TrainingQuizAttempt::query()
            ->where('user_id', $user->id)
            ->whereIn('training_quiz_id', $quizzes->pluck('id'))
            ->orderByDesc('attempt_number')
            ->get()
            ->groupBy('training_quiz_id');

        return view('trainee.quizzes.index', compact('quizzes', 'attemptsByQuiz'));
    }

    public function show(Request $request, TrainingCourse $course, TrainingQuiz $quiz): View
    {
        $user = $request->user();
        $this->authorizeQuizAccess($user, $course, $quiz);

        $quiz->load(['module', 'lesson'])->loadCount('questions');

        $inProgress = TrainingQuizAttempt::query()
            ->where('training_quiz_id', $quiz->id)
            ->where('user_id', $user->id)
            ->where('status', TrainingQuizAttempt::STATUS_IN_PROGRESS)
            ->first();

        if ($inProgress && $inProgress->isExpired()) {
            $this->gradeAndFinalizeAttempt($inProgress, $quiz, []);
        }

        $attempts = TrainingQuizAttempt::query()
            ->where('training_quiz_id', $quiz->id)
            ->where('user_id', $user->id)
            ->orderByDesc('attempt_number')
            ->get();

        $activeAttempt = $attempts->firstWhere('status', TrainingQuizAttempt::STATUS_IN_PROGRESS);
        $attemptsUsed = $attempts->count();
        $canStart = $activeAttempt === null
            && $attemptsUsed < $quiz->max_attempts
            && $quiz->questions_count > 0;

        return view('trainee.quizzes.show', compact(
            'course',
            'quiz',
            'attempts',
            'activeAttempt',
            'attemptsUsed',
            'canStart'
        ));
    }

    public function start(Request $request, TrainingCourse $course, TrainingQuiz $quiz): RedirectResponse
    {
        $user = $request->user();
        $this->authorizeQuizAccess($user, $course, $quiz);

        $quiz->load('questions');
        if ($quiz->questions->isEmpty()) {
            return back()->with('error', 'This quiz has no questions yet.');
        }

        $inProgress = TrainingQuizAttempt::query()
            ->where('training_quiz_id', $quiz->id)
            ->where('user_id', $user->id)
            ->where('status', TrainingQuizAttempt::STATUS_IN_PROGRESS)
            ->first();

        if ($inProgress) {
            if (! $inProgress->isExpired()) {
                return redirect()->route('training.my-courses.quizzes.attempt', [$course, $quiz, $inProgress]);
            }
            $this->gradeAndFinalizeAttempt($inProgress, $quiz, []);
        }

        $existingCount = TrainingQuizAttempt::query()
            ->where('training_quiz_id', $quiz->id)
            ->where('user_id', $user->id)
            ->count();

        if ($existingCount >= $quiz->max_attempts) {
            return redirect()
                ->route('training.my-courses.quizzes.show', [$course, $quiz])
                ->with('error', 'Maximum attempt limit reached for this quiz.');
        }

        $questionIds = $quiz->questions->pluck('id')->values()->all();
        if ($quiz->randomize_questions) {
            shuffle($questionIds);
        }

        $nextAttemptNumber = ((int) TrainingQuizAttempt::query()
            ->where('training_quiz_id', $quiz->id)
            ->where('user_id', $user->id)
            ->max('attempt_number')) + 1;

        $now = now();
        $attempt = TrainingQuizAttempt::create([
            'training_quiz_id' => $quiz->id,
            'user_id' => $user->id,
            'attempt_number' => $nextAttemptNumber,
            'question_order' => $questionIds,
            'started_at' => $now,
            'expires_at' => $quiz->time_limit_minutes > 0 ? $now->copy()->addMinutes($quiz->time_limit_minutes) : null,
            'status' => TrainingQuizAttempt::STATUS_IN_PROGRESS,
            'total_marks' => (int) ($quiz->total_marks ?: $quiz->questions->sum('marks')),
        ]);

        return redirect()->route('training.my-courses.quizzes.attempt', [$course, $quiz, $attempt]);
    }

    public function attempt(Request $request, TrainingCourse $course, TrainingQuiz $quiz, TrainingQuizAttempt $attempt): View|RedirectResponse
    {
        $user = $request->user();
        $this->authorizeQuizAccess($user, $course, $quiz);
        abort_unless((int) $attempt->user_id === (int) $user->id && (int) $attempt->training_quiz_id === (int) $quiz->id, 404);

        if ($attempt->status !== TrainingQuizAttempt::STATUS_IN_PROGRESS) {
            return redirect()->route('training.my-courses.quizzes.result', [$course, $quiz, $attempt]);
        }

        if ($attempt->isExpired()) {
            $this->gradeAndFinalizeAttempt($attempt, $quiz, []);

            return redirect()
                ->route('training.my-courses.quizzes.result', [$course, $quiz, $attempt])
                ->with('warning', 'Time expired. Your quiz attempt was automatically submitted.');
        }

        $quiz->load('questions.options');
        $questions = $this->orderedQuestionsForAttempt($quiz, $attempt);

        if ($quiz->randomize_options) {
            $questions->each(function ($question) {
                $question->setRelation('options', $question->options->shuffle()->values());
            });
        }

        $remainingSeconds = $attempt->expires_at
            ? max(0, (int) now()->diffInSeconds($attempt->expires_at, false))
            : null;

        return view('trainee.quizzes.attempt', compact(
            'course',
            'quiz',
            'attempt',
            'questions',
            'remainingSeconds'
        ));
    }

    public function submit(Request $request, TrainingCourse $course, TrainingQuiz $quiz, TrainingQuizAttempt $attempt): RedirectResponse
    {
        $user = $request->user();
        $this->authorizeQuizAccess($user, $course, $quiz);
        abort_unless((int) $attempt->user_id === (int) $user->id && (int) $attempt->training_quiz_id === (int) $quiz->id, 404);

        if ($attempt->status !== TrainingQuizAttempt::STATUS_IN_PROGRESS) {
            return redirect()->route('training.my-courses.quizzes.result', [$course, $quiz, $attempt]);
        }

        $submittedAnswers = $request->input('answers', []);
        if (! is_array($submittedAnswers)) {
            $submittedAnswers = [];
        }

        $this->gradeAndFinalizeAttempt($attempt, $quiz, $submittedAnswers);

        return redirect()
            ->route('training.my-courses.quizzes.result', [$course, $quiz, $attempt])
            ->with('success', 'Quiz submitted successfully.');
    }

    public function result(Request $request, TrainingCourse $course, TrainingQuiz $quiz, TrainingQuizAttempt $attempt): View|RedirectResponse
    {
        $user = $request->user();
        $this->authorizeQuizAccess($user, $course, $quiz);
        abort_unless((int) $attempt->user_id === (int) $user->id && (int) $attempt->training_quiz_id === (int) $quiz->id, 404);

        if ($attempt->status === TrainingQuizAttempt::STATUS_IN_PROGRESS) {
            return redirect()->route('training.my-courses.quizzes.attempt', [$course, $quiz, $attempt]);
        }

        $quiz->load('questions.options');
        $attempt->load('answers');

        $questions = $this->orderedQuestionsForAttempt($quiz, $attempt);
        $answersByQuestion = $attempt->answers->keyBy('training_question_id');

        return view('trainee.quizzes.result', compact(
            'course',
            'quiz',
            'attempt',
            'questions',
            'answersByQuestion'
        ));
    }

    protected function orderedQuestionsForAttempt(TrainingQuiz $quiz, TrainingQuizAttempt $attempt)
    {
        $order = $attempt->question_order;
        if (empty($order) || ! is_array($order)) {
            return $quiz->questions;
        }

        $keyed = $quiz->questions->keyBy('id');
        $ordered = collect();
        foreach ($order as $qid) {
            if ($keyed->has((int) $qid)) {
                $ordered->push($keyed->get((int) $qid));
            }
        }

        foreach ($quiz->questions as $q) {
            if (! $ordered->contains('id', $q->id)) {
                $ordered->push($q);
            }
        }

        return $ordered;
    }

    protected function gradeAndFinalizeAttempt(TrainingQuizAttempt $attempt, TrainingQuiz $quiz, array $submittedAnswers): void
    {
        $quiz->loadMissing('questions.options');

        DB::transaction(function () use ($attempt, $quiz, $submittedAnswers) {
            $score = 0.0;
            $hasManualReview = false;
            $now = now();

            foreach ($quiz->questions as $question) {
                $raw = $submittedAnswers[$question->id] ?? [];
                if (! is_array($raw)) {
                    $raw = [];
                }

                $selectedOptionIds = null;
                $booleanAnswer = null;
                $textAnswer = null;
                $codeAnswer = null;
                $isCorrect = null;
                $marksAwarded = 0.0;
                $needsManualReview = false;

                if ($question->question_type === 'single_choice') {
                    $selectedId = isset($raw['option_id']) && $raw['option_id'] !== '' ? (int) $raw['option_id'] : null;
                    $selectedOptionIds = $selectedId !== null ? [$selectedId] : [];
                    $correctIds = $question->options->where('is_correct', true)->pluck('id')->map(fn ($id) => (int) $id)->all();
                    $isCorrect = $selectedId !== null && in_array($selectedId, $correctIds, true);
                    $marksAwarded = $isCorrect ? (float) $question->marks : 0.0;
                } elseif ($question->question_type === 'multiple_choice') {
                    $selectedIds = collect($raw['option_ids'] ?? [])
                        ->map(fn ($id) => (int) $id)
                        ->filter(fn ($id) => $id > 0)
                        ->unique()
                        ->sort()
                        ->values()
                        ->all();
                    $selectedOptionIds = $selectedIds;

                    $correctIds = $question->options->where('is_correct', true)
                        ->pluck('id')
                        ->map(fn ($id) => (int) $id)
                        ->sort()
                        ->values()
                        ->all();

                    if ($selectedIds === $correctIds && ! empty($correctIds)) {
                        $isCorrect = true;
                        $marksAwarded = (float) $question->marks;
                    } elseif ($question->partial_marks && ! empty($selectedIds) && ! empty($correctIds)) {
                        $wrongSelected = array_diff($selectedIds, $correctIds);
                        if (empty($wrongSelected)) {
                            $correctSelectedCount = count(array_intersect($selectedIds, $correctIds));
                            $isCorrect = false;
                            $marksAwarded = round(($correctSelectedCount / count($correctIds)) * (float) $question->marks, 2);
                        } else {
                            $isCorrect = false;
                            $marksAwarded = 0.0;
                        }
                    } else {
                        $isCorrect = false;
                        $marksAwarded = 0.0;
                    }
                } elseif ($question->question_type === 'true_false') {
                    if (array_key_exists('boolean_answer', $raw) && $raw['boolean_answer'] !== null && $raw['boolean_answer'] !== '') {
                        $booleanAnswer = filter_var($raw['boolean_answer'], FILTER_VALIDATE_BOOLEAN);
                        $isCorrect = $booleanAnswer === (bool) $question->true_false_answer;
                        $marksAwarded = $isCorrect ? (float) $question->marks : 0.0;
                    } else {
                        $isCorrect = false;
                        $marksAwarded = 0.0;
                    }
                } elseif ($question->question_type === 'short_answer') {
                    $textAnswer = isset($raw['text_answer']) ? trim((string) $raw['text_answer']) : null;
                    $needsManualReview = true;
                    $marksAwarded = null;
                    $hasManualReview = true;
                } elseif ($question->question_type === 'coding') {
                    $codeAnswer = isset($raw['code_answer']) ? (string) $raw['code_answer'] : null;
                    $needsManualReview = true;
                    $marksAwarded = null;
                    $hasManualReview = true;
                }

                TrainingQuizAnswer::updateOrCreate(
                    [
                        'training_quiz_attempt_id' => $attempt->id,
                        'training_question_id' => $question->id,
                    ],
                    [
                        'selected_option_ids' => $selectedOptionIds,
                        'boolean_answer' => $booleanAnswer,
                        'text_answer' => $textAnswer,
                        'code_answer' => $codeAnswer,
                        'code_language' => $question->code_language,
                        'is_correct' => $isCorrect,
                        'marks_awarded' => $marksAwarded,
                        'needs_manual_review' => $needsManualReview,
                    ]
                );

                $score += (float) ($marksAwarded ?? 0);
            }

            $totalMarks = (int) ($attempt->total_marks ?: $quiz->total_marks ?: $quiz->questions->sum('marks'));
            $percentage = $totalMarks > 0 ? round(($score / $totalMarks) * 100, 2) : 0.0;
            $isPassed = $hasManualReview ? null : ($score >= (float) $quiz->passing_marks);

            $attempt->update([
                'submitted_at' => $now,
                'status' => $hasManualReview ? TrainingQuizAttempt::STATUS_PENDING_REVIEW : TrainingQuizAttempt::STATUS_EVALUATED,
                'score' => round($score, 2),
                'total_marks' => $totalMarks,
                'percentage' => $percentage,
                'is_passed' => $isPassed,
                'evaluated_at' => $hasManualReview ? null : $now,
            ]);
        });
    }
}
