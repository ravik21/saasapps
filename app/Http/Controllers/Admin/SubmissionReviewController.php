<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\TrainingAssignment;
use App\Models\TrainingAssignmentSubmission;
use App\Models\TrainingCourse;
use App\Models\TrainingQuizAttempt;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class SubmissionReviewController extends Controller
{
    /**
     * Display Admin Submissions & Reviews list.
     */
    public function index(Request $request): View
    {
        $courseId = $request->query('course');
        $assignmentId = $request->query('assignment');
        $traineeId = $request->query('trainee');
        $status = trim((string) $request->query('status', ''));
        $dateFrom = trim((string) $request->query('date_from', ''));
        $dateTo = trim((string) $request->query('date_to', ''));
        $lateOnly = $request->boolean('late');

        $query = TrainingAssignmentSubmission::query()
            ->with(['assignment.course', 'user', 'reviewer'])
            ->latest('submitted_at')
            ->latest('id');

        if ($courseId) {
            $query->whereHas('assignment', fn ($q) => $q->where('training_course_id', (int) $courseId));
        }
        if ($assignmentId) {
            $query->where('training_assignment_id', (int) $assignmentId);
        }
        if ($traineeId) {
            $query->where('user_id', (int) $traineeId);
        }
        if (in_array($status, array_keys(TrainingAssignmentSubmission::STATUSES), true)) {
            $query->where('status', $status);
        }
        if ($dateFrom !== '') {
            $query->whereDate('submitted_at', '>=', $dateFrom);
        }
        if ($dateTo !== '') {
            $query->whereDate('submitted_at', '<=', $dateTo);
        }
        if ($lateOnly) {
            $query->where('is_late', true);
        }

        $submissions = $query->paginate(config('app.pagination_per_page', 15))->withQueryString();

        $courses = TrainingCourse::orderBy('sort_order')->orderBy('title')->get(['id', 'title']);
        $assignments = TrainingAssignment::orderBy('title')->get(['id', 'title']);
        $trainees = User::whereHas('roles', fn ($q) => $q->where('name', 'Trainee'))
            ->orderBy('name')
            ->get(['id', 'name']);

        return view('admin.training.submissions.index', compact(
            'submissions',
            'courses',
            'assignments',
            'trainees',
            'courseId',
            'assignmentId',
            'traineeId',
            'status',
            'dateFrom',
            'dateTo',
            'lateOnly'
        ));
    }

    /**
     * Show a single assignment submission for Admin review and grading.
     */
    public function show(TrainingAssignmentSubmission $submission): View
    {
        $submission->load(['assignment.course', 'assignment.module', 'assignment.lesson', 'user', 'reviewer']);

        $attemptHistory = TrainingAssignmentSubmission::query()
            ->where('training_assignment_id', $submission->training_assignment_id)
            ->where('user_id', $submission->user_id)
            ->orderByDesc('attempt_number')
            ->get();

        return view('admin.training.submissions.show', compact('submission', 'attemptHistory'));
    }

    /**
     * Evaluate (grade, request revision, or reject) an assignment submission.
     */
    public function evaluate(Request $request, TrainingAssignmentSubmission $submission): RedirectResponse
    {
        $submission->loadMissing('assignment');
        $maxMarks = (int) $submission->assignment->max_marks;

        $validated = $request->validate([
            'action' => ['required', Rule::in(['grade', 'request_revision', 'reject', 'under_review'])],
            'marks_awarded' => ['nullable', 'numeric', 'min:0', "max:{$maxMarks}"],
            'feedback' => ['nullable', 'string', 'max:5000'],
        ]);

        if ($validated['action'] === 'grade' && $validated['marks_awarded'] === null) {
            throw ValidationException::withMessages([
                'marks_awarded' => 'Marks are required when grading a submission.',
            ]);
        }

        $statusMap = [
            'grade' => TrainingAssignmentSubmission::STATUS_GRADED,
            'request_revision' => TrainingAssignmentSubmission::STATUS_REVISION_REQUESTED,
            'reject' => TrainingAssignmentSubmission::STATUS_REJECTED,
            'under_review' => TrainingAssignmentSubmission::STATUS_UNDER_REVIEW,
        ];

        $submission->update([
            'status' => $statusMap[$validated['action']],
            'marks_awarded' => $validated['action'] === 'grade' ? (float) $validated['marks_awarded'] : null,
            'feedback' => $validated['feedback'] ?? null,
            'reviewed_by' => $request->user()->id,
            'reviewed_at' => now(),
        ]);

        return redirect()
            ->route('admin.training.submissions.show', $submission)
            ->with('success', 'Submission evaluation saved.');
    }

    /**
     * Securely download a private submission attachment (Admin only).
     */
    public function download(TrainingAssignmentSubmission $submission): StreamedResponse
    {
        abort_unless($submission->file_path && Storage::disk('local')->exists($submission->file_path), 404);

        $downloadName = basename($submission->original_filename ?: $submission->file_path);

        return Storage::disk('local')->download($submission->file_path, $downloadName);
    }

    /**
     * Show a trainee's quiz attempt for Admin inspection and manual grading of subjective answers.
     */
    public function showQuizAttempt(TrainingQuizAttempt $attempt): View
    {
        $attempt->load([
            'quiz.course',
            'quiz.module',
            'quiz.lesson',
            'quiz.questions.options',
            'user',
            'evaluator',
            'answers',
        ]);

        $answersByQuestion = $attempt->answers->keyBy('training_question_id');

        return view('admin.training.quizzes.attempt', compact('attempt', 'answersByQuestion'));
    }

    /**
     * Evaluate (grade subjective questions and finalize) a trainee quiz attempt.
     */
    public function evaluateQuizAttempt(Request $request, TrainingQuizAttempt $attempt): RedirectResponse
    {
        $attempt->loadMissing(['quiz.questions', 'answers']);

        $validated = $request->validate([
            'marks' => ['nullable', 'array'],
            'marks.*' => ['nullable', 'numeric', 'min:0'],
            'reviewer_feedback' => ['nullable', 'array'],
            'reviewer_feedback.*' => ['nullable', 'string', 'max:2000'],
            'feedback' => ['nullable', 'string', 'max:5000'],
        ]);

        DB::transaction(function () use ($request, $attempt, $validated) {
            $answersByQuestion = $attempt->answers->keyBy('training_question_id');
            $totalScore = 0.0;

            foreach ($attempt->quiz->questions as $question) {
                $answer = $answersByQuestion->get($question->id);
                if (! $answer) {
                    continue;
                }

                if ($answer->needs_manual_review || ! $question->isObjective()) {
                    $awarded = isset($validated['marks'][$question->id])
                        ? min((float) $validated['marks'][$question->id], (float) $question->marks)
                        : (float) ($answer->marks_awarded ?? 0);

                    $answer->update([
                        'marks_awarded' => $awarded,
                        'is_correct' => $awarded >= (float) $question->marks,
                        'needs_manual_review' => false,
                        'reviewer_feedback' => $validated['reviewer_feedback'][$question->id] ?? $answer->reviewer_feedback,
                    ]);
                }

                $totalScore += (float) ($answer->fresh()->marks_awarded ?? 0);
            }

            $totalMarks = (int) ($attempt->total_marks ?: $attempt->quiz->total_marks);
            $percentage = $totalMarks > 0 ? round(($totalScore / $totalMarks) * 100, 2) : 0;

            $attempt->update([
                'score' => round($totalScore, 2),
                'total_marks' => $totalMarks,
                'percentage' => $percentage,
                'is_passed' => $totalScore >= (float) $attempt->quiz->passing_marks,
                'status' => TrainingQuizAttempt::STATUS_EVALUATED,
                'evaluated_by' => $request->user()->id,
                'evaluated_at' => now(),
                'feedback' => $validated['feedback'] ?? $attempt->feedback,
            ]);
        });

        return redirect()
            ->route('admin.training.quiz-attempts.show', $attempt)
            ->with('success', 'Quiz attempt evaluation saved.');
    }
}
