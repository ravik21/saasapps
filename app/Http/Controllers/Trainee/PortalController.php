<?php

namespace App\Http\Controllers\Trainee;

use App\Http\Controllers\Controller;
use App\Models\TrainingAssignment;
use App\Models\TrainingAssignmentSubmission;
use App\Models\TrainingEnrollment;
use App\Models\TrainingLessonProgress;
use App\Models\TrainingQuiz;
use App\Models\TrainingQuizAttempt;
use App\Services\TrainingChapterQuizService;
use App\Services\TrainingProgressService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;

class PortalController extends Controller
{
    public function __construct(
        protected TrainingProgressService $progressService,
        protected TrainingChapterQuizService $chapterQuizService
    ) {
    }

    /**
     * Load visible (active/completed) enrollments for published courses belonging to the user.
     */
    protected function loadTraineeEnrollments($user)
    {
        if (! Schema::hasTable('training_enrollments') || ! Schema::hasTable('training_courses')) {
            return collect();
        }

        $completedLessonIds = $this->progressService->completedLessonIdsForUser($user);

        return TrainingEnrollment::query()
            ->visibleToTrainee()
            ->where('user_id', $user->id)
            ->whereHas('course', fn ($q) => $q->published())
            ->with(['course' => function ($q) {
                $q->withCount(['publishedModules'])
                    ->with(['publishedModules.publishedLessons']);
            }])
            ->latest('assigned_at')
            ->get()
            ->map(function (TrainingEnrollment $enrollment) use ($user, $completedLessonIds) {
                $stats = $this->progressService->courseProgress($user, $enrollment->course, $completedLessonIds);
                $enrollment->progress_stats = $stats;
                return $enrollment;
            });
    }

    /**
     * Display the Trainee learning dashboard.
     */
    public function dashboard(Request $request): View
    {
        $user = $request->user();
        $enrollments = $this->loadTraineeEnrollments($user);

        $totalAssigned = $enrollments->count();
        $completedCourses = $enrollments->filter(fn ($e) => $e->isCompleted() || $e->progress_stats['status_label'] === 'Completed')->count();
        $coursesInProgress = $enrollments->filter(fn ($e) => ! $e->isCompleted() && $e->progress_stats['status_label'] === 'In Progress')->count();

        $totalLessons = $enrollments->sum(fn ($e) => $e->progress_stats['total_lessons']);
        $completedLessons = $enrollments->sum(fn ($e) => $e->progress_stats['completed_lessons']);
        $pendingLessons = max(0, $totalLessons - $completedLessons);
        $overallProgress = $totalLessons > 0 ? (int) round(($completedLessons / $totalLessons) * 100) : 0;

        // Recently accessed courses
        $recentCourseIds = Schema::hasTable('training_lesson_progress')
            ? TrainingLessonProgress::query()
                ->where('user_id', $user->id)
                ->whereNotNull('last_accessed_at')
                ->with('lesson.module')
                ->orderByDesc('last_accessed_at')
                ->get()
                ->map(fn ($p) => $p->lesson?->module?->training_course_id)
                ->filter()
                ->unique()
                ->values()
            : collect();

        $recentCourses = $recentCourseIds
            ->map(fn ($courseId) => $enrollments->firstWhere('training_course_id', $courseId))
            ->filter()
            ->take(3)
            ->values();

        $continueEnrollment = $recentCourses->first(fn ($e) => $e->progress_stats['status_label'] !== 'Completed')
            ?? $enrollments->first(fn ($e) => $e->progress_stats['status_label'] !== 'Completed')
            ?? $enrollments->first();

        $upcomingTargets = $enrollments
            ->filter(fn ($e) => $e->target_completion_date !== null && $e->progress_stats['status_label'] !== 'Completed')
            ->sortBy('target_completion_date')
            ->take(5)
            ->values();

        return view('trainee.dashboard', [
            'user' => $user,
            'assignedCourses' => $enrollments,
            'totalAssigned' => $totalAssigned,
            'coursesInProgress' => $coursesInProgress,
            'completedCourses' => $completedCourses,
            'overallProgress' => $overallProgress,
            'completedLessons' => $completedLessons,
            'pendingLessons' => $pendingLessons,
            'recentCourses' => $recentCourses,
            'continueEnrollment' => $continueEnrollment,
            'upcomingTargets' => $upcomingTargets,
        ]);
    }

    /**
     * Display courses assigned to the logged-in trainee.
     */
    public function myCourses(Request $request): View
    {
        $user = $request->user();
        $filter = trim((string) $request->query('filter', 'all'));
        if (! in_array($filter, ['all', 'not_started', 'in_progress', 'completed'], true)) {
            $filter = 'all';
        }

        $enrollments = $this->loadTraineeEnrollments($user);

        if ($filter === 'not_started') {
            $enrollments = $enrollments->filter(fn ($e) => $e->progress_stats['status_label'] === 'Not Started')->values();
        } elseif ($filter === 'in_progress') {
            $enrollments = $enrollments->filter(fn ($e) => $e->progress_stats['status_label'] === 'In Progress')->values();
        } elseif ($filter === 'completed') {
            $enrollments = $enrollments->filter(fn ($e) => $e->progress_stats['status_label'] === 'Completed' || $e->isCompleted())->values();
        }

        return view('trainee.courses', [
            'user' => $user,
            'enrollments' => $enrollments,
            'filter' => $filter,
        ]);
    }

    /**
     * Display personal learning progress for the logged-in trainee.
     */
    public function myProgress(Request $request): View
    {
        $user = $request->user();
        $enrollments = $this->loadTraineeEnrollments($user);

        $totalLessons = $enrollments->sum(fn ($e) => $e->progress_stats['total_lessons']);
        $completedLessons = $enrollments->sum(fn ($e) => $e->progress_stats['completed_lessons']);
        $pendingLessons = max(0, $totalLessons - $completedLessons);
        $overallProgress = $totalLessons > 0 ? (int) round(($completedLessons / $totalLessons) * 100) : 0;

        $enrolledCourseIds = $enrollments->pluck('training_course_id')->all();

        $assignmentSubmissions = Schema::hasTable('training_assignment_submissions') && ! empty($enrolledCourseIds)
            ? TrainingAssignmentSubmission::query()
                ->with(['assignment.course'])
                ->where('user_id', $user->id)
                ->whereHas('assignment', fn ($q) => $q->published()->whereIn('training_course_id', $enrolledCourseIds))
                ->latest('submitted_at')
                ->get()
            : collect();

        $publishedAssignmentsCount = Schema::hasTable('training_assignments') && ! empty($enrolledCourseIds)
            ? TrainingAssignment::published()->whereIn('training_course_id', $enrolledCourseIds)->count()
            : 0;

        $availableQuizzes = Schema::hasTable('training_quizzes') && ! empty($enrolledCourseIds)
            ? TrainingQuiz::query()
                ->chapterBased()
                ->published()
                ->whereIn('training_course_id', $enrolledCourseIds)
                ->with([
                    'course',
                    'module',
                    'lesson.module',
                    'questions.options',
                    'attempts' => fn ($q) => $q->where('user_id', $user->id),
                ])
                ->get()
                ->filter(fn (TrainingQuiz $quiz) => $this->chapterQuizService->isAvailable($quiz))
                ->values()
            : collect();

        $availableQuizIds = $availableQuizzes->pluck('id')->all();

        $quizAttempts = Schema::hasTable('training_quiz_attempts') && ! empty($availableQuizIds)
            ? TrainingQuizAttempt::query()
                ->with(['quiz.course'])
                ->where('user_id', $user->id)
                ->whereIn('training_quiz_id', $availableQuizIds)
                ->latest('started_at')
                ->get()
            : collect();

        $publishedQuizzesCount = $availableQuizzes->count();

        return view('trainee.progress', [
            'user' => $user,
            'overallProgress' => $overallProgress,
            'completedLessons' => $completedLessons,
            'pendingLessons' => $pendingLessons,
            'courseProgress' => $enrollments,
            'assignmentSubmissions' => $assignmentSubmissions,
            'publishedAssignmentsCount' => $publishedAssignmentsCount,
            'quizAttempts' => $quizAttempts,
            'publishedQuizzesCount' => $publishedQuizzesCount,
        ]);
    }
}
