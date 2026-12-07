<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\TrainingAssignment;
use App\Models\TrainingAssignmentSubmission;
use App\Models\TrainingCourse;
use App\Models\TrainingModule;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class ReportController extends Controller
{
    public function index(Request $request): View
    {
        $courseId = $request->query('course');
        $moduleId = $request->query('module');
        $assignmentId = $request->query('assignment');
        $traineeId = $request->query('trainee');
        $status = trim((string) $request->query('status', ''));
        $dateFrom = trim((string) $request->query('date_from', ''));
        $dateTo = trim((string) $request->query('date_to', ''));

        // Assignment & Submission metrics
        $assignmentQuery = TrainingAssignment::query();
        if ($courseId) {
            $assignmentQuery->where('training_course_id', (int) $courseId);
        }
        if ($moduleId) {
            $assignmentQuery->where('training_module_id', (int) $moduleId);
        }
        $totalAssignments = $assignmentQuery->count();

        $submissionQuery = TrainingAssignmentSubmission::query();
        if ($courseId) {
            $submissionQuery->whereHas('assignment', fn ($q) => $q->where('training_course_id', (int) $courseId));
        }
        if ($moduleId) {
            $submissionQuery->whereHas('assignment', fn ($q) => $q->where('training_module_id', (int) $moduleId));
        }
        if ($assignmentId) {
            $submissionQuery->where('training_assignment_id', (int) $assignmentId);
        }
        if ($traineeId) {
            $submissionQuery->where('user_id', (int) $traineeId);
        }
        if ($status !== '' && in_array($status, array_keys(TrainingAssignmentSubmission::STATUSES), true)) {
            $submissionQuery->where('status', $status);
        }
        if ($dateFrom !== '') {
            $submissionQuery->whereDate('submitted_at', '>=', $dateFrom);
        }
        if ($dateTo !== '') {
            $submissionQuery->whereDate('submitted_at', '<=', $dateTo);
        }

        $totalSubmissions = (clone $submissionQuery)->count();
        $pendingReviews = (clone $submissionQuery)->whereIn('status', [
            TrainingAssignmentSubmission::STATUS_SUBMITTED,
            TrainingAssignmentSubmission::STATUS_UNDER_REVIEW,
        ])->count();
        $gradedSubmissions = (clone $submissionQuery)->where('status', TrainingAssignmentSubmission::STATUS_GRADED)->count();
        $lateSubmissions = (clone $submissionQuery)->where('is_late', true)->count();

        // Course-wise performance summary
        $coursePerformance = TrainingCourse::query()
            ->when($courseId, fn ($q) => $q->whereKey((int) $courseId))
            ->withCount(['assignments'])
            ->orderBy('sort_order')
            ->get();

        $courseUserIds = null;
        if ($courseId) {
            $enrolledUserIds = \App\Models\TrainingEnrollment::query()
                ->where('training_course_id', (int) $courseId)
                ->pluck('user_id');
            $submittedUserIds = TrainingAssignmentSubmission::query()
                ->whereHas('assignment', fn ($a) => $a->where('training_course_id', (int) $courseId))
                ->pluck('user_id');
            $courseUserIds = $enrolledUserIds->merge($submittedUserIds)->unique()->values()->all();
        }

        // Trainee-wise paginated performance
        $traineePerformance = User::query()
            ->whereHas('roles', fn ($q) => $q->where('name', 'Trainee'))
            ->when($traineeId, fn ($q) => $q->whereKey((int) $traineeId))
            ->when($courseUserIds !== null, fn ($q) => $q->whereIn('id', empty($courseUserIds) ? [0] : $courseUserIds))
            ->orderBy('name')
            ->paginate(10)
            ->withQueryString();

        $traineeIds = $traineePerformance->getCollection()->pluck('id')->all();
        $submissionsByUser = ! empty($traineeIds)
            ? TrainingAssignmentSubmission::query()
                ->whereIn('user_id', $traineeIds)
                ->groupBy('user_id')
                ->select('user_id', DB::raw('COUNT(*) as total'))
                ->pluck('total', 'user_id')
            : collect();

        $gradedByUser = ! empty($traineeIds)
            ? TrainingAssignmentSubmission::query()
                ->whereIn('user_id', $traineeIds)
                ->where('status', TrainingAssignmentSubmission::STATUS_GRADED)
                ->groupBy('user_id')
                ->select('user_id', DB::raw('COUNT(*) as total'))
                ->pluck('total', 'user_id')
            : collect();

        $traineePerformance->getCollection()->transform(function (User $t) use ($submissionsByUser, $gradedByUser) {
            $t->submissions_count = (int) ($submissionsByUser[$t->id] ?? 0);
            $t->graded_submissions_count = (int) ($gradedByUser[$t->id] ?? 0);
            return $t;
        });

        $courses = TrainingCourse::orderBy('sort_order')->orderBy('title')->get(['id', 'title']);
        $modules = TrainingModule::orderBy('title')->get(['id', 'title']);
        $assignments = TrainingAssignment::orderBy('title')->get(['id', 'title']);
        $trainees = User::whereHas('roles', fn ($q) => $q->where('name', 'Trainee'))->orderBy('name')->get(['id', 'name']);

        return view('admin.training.reports', compact(
            'totalAssignments',
            'totalSubmissions',
            'pendingReviews',
            'gradedSubmissions',
            'lateSubmissions',
            'coursePerformance',
            'traineePerformance',
            'courses',
            'modules',
            'assignments',
            'trainees',
            'courseId',
            'moduleId',
            'assignmentId',
            'traineeId',
            'status',
            'dateFrom',
            'dateTo'
        ));
    }
}
