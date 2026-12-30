<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\TrainingCourse;
use App\Models\TrainingEnrollment;
use App\Models\User;
use App\Services\TrainingProgressService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class EnrollmentController extends Controller
{
    public function __construct(protected TrainingProgressService $progressService)
    {
    }

    /**
     * Display paginated, filterable enrollments list.
     */
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('search', ''));
        $traineeId = $request->query('trainee');
        $courseId = $request->query('course');
        $status = trim((string) $request->query('status', ''));

        $query = TrainingEnrollment::query()
            ->with(['user', 'course.publishedModules.publishedLessons', 'assignedBy'])
            ->latest('assigned_at')
            ->latest('id');

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->whereHas('user', function ($uq) use ($search) {
                    $uq->where('name', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%");
                })->orWhereHas('course', function ($cq) use ($search) {
                    $cq->where('title', 'like', "%{$search}%")
                        ->orWhere('technology', 'like', "%{$search}%");
                });
            });
        }

        if ($traineeId) {
            $query->where('user_id', (int) $traineeId);
        }

        if ($courseId) {
            $query->where('training_course_id', (int) $courseId);
        }

        if (in_array($status, array_keys(TrainingEnrollment::STATUSES), true)) {
            $query->where('status', $status);
        }

        $enrollments = $query->paginate(config('app.pagination_per_page', 15))->withQueryString();

        // Preload completed lesson IDs per user in one query to avoid N+1
        $userIds = $enrollments->getCollection()->pluck('user_id')->unique()->filter()->values()->all();
        $completedByUser = ! empty($userIds)
            ? \App\Models\TrainingLessonProgress::query()
                ->whereIn('user_id', $userIds)
                ->whereNotNull('completed_at')
                ->get(['user_id', 'training_lesson_id'])
                ->groupBy('user_id')
                ->map(fn ($rows) => $rows->pluck('training_lesson_id'))
            : collect();

        // Attach dynamic progress summary for each visible enrollment
        $enrollments->getCollection()->transform(function (TrainingEnrollment $enrollment) use ($completedByUser) {
            if ($enrollment->user && $enrollment->course) {
                $enrollment->progress_summary = $this->progressService->courseProgress(
                    $enrollment->user,
                    $enrollment->course,
                    $completedByUser->get($enrollment->user_id, collect())
                );
            } else {
                $enrollment->progress_summary = [
                    'total_lessons' => 0,
                    'completed_lessons' => 0,
                    'percentage' => 0,
                    'status_label' => 'Not Started',
                ];
            }

            return $enrollment;
        });

        $trainees = User::whereHas('roles', fn ($q) => $q->where('name', 'Trainee'))
            ->orderBy('name')
            ->get(['id', 'name', 'email']);

        $courses = TrainingCourse::orderBy('sort_order')->orderBy('title')->get(['id', 'title']);

        return view('admin.training.enrollments', compact(
            'enrollments',
            'trainees',
            'courses',
            'search',
            'traineeId',
            'courseId',
            'status'
        ));
    }

    /**
     * Show form to enroll a trainee in one or multiple eligible courses.
     */
    public function create(Request $request): View
    {
        $trainees = User::whereHas('roles', fn ($q) => $q->where('name', 'Trainee'))
            ->orderBy('name')
            ->get(['id', 'name', 'email']);

        $eligibleCourses = $this->eligibleCoursesQuery()->get();
        $selectedTraineeId = $request->query('trainee');

        $activeEnrollmentsByTrainee = TrainingEnrollment::query()
            ->whereIn('user_id', $trainees->pluck('id'))
            ->where('status', TrainingEnrollment::STATUS_ACTIVE)
            ->get(['user_id', 'training_course_id'])
            ->groupBy('user_id')
            ->map(fn ($rows) => $rows->pluck('training_course_id')->map(fn ($id) => (int) $id)->unique()->values()->all())
            ->toArray();

        return view('admin.training.enrollments.create', compact(
            'trainees',
            'eligibleCourses',
            'selectedTraineeId',
            'activeEnrollmentsByTrainee'
        ));
    }

    /**
     * Store one or more enrollments for a trainee.
     */
    public function store(Request $request): RedirectResponse
    {
        $courseIdsInput = $request->input('course_ids', []);
        if (empty($courseIdsInput) && $request->filled('training_course_id')) {
            $courseIdsInput = [$request->input('training_course_id')];
        }
        $request->merge(['course_ids' => array_values(array_unique(array_filter((array) $courseIdsInput)))]);

        $validated = $request->validate([
            'user_id' => ['required', 'integer', 'exists:users,id'],
            'course_ids' => ['required', 'array', 'min:1'],
            'course_ids.*' => ['integer', 'exists:training_courses,id'],
            'target_completion_date' => ['nullable', 'date'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ]);

        $trainee = User::findOrFail($validated['user_id']);
        if (! $trainee->hasRole('Trainee')) {
            throw ValidationException::withMessages([
                'user_id' => 'Selected user does not hold the Trainee role.',
            ]);
        }

        $courses = TrainingCourse::whereIn('id', $validated['course_ids'])->get();
        foreach ($courses as $course) {
            if (! $course->isPublished() || ! $course->hasPublishedCurriculum()) {
                throw ValidationException::withMessages([
                    'course_ids' => "Course \"{$course->title}\" must be published and have at least one published module and lesson before enrollment.",
                ]);
            }

            $alreadyActive = TrainingEnrollment::query()
                ->where('user_id', $trainee->id)
                ->where('training_course_id', $course->id)
                ->where('status', TrainingEnrollment::STATUS_ACTIVE)
                ->exists();

            if ($alreadyActive) {
                throw ValidationException::withMessages([
                    'course_ids' => "{$trainee->name} already has an active enrollment in \"{$course->title}\".",
                ]);
            }
        }

        DB::transaction(function () use ($trainee, $courses, $validated, $request) {
            foreach ($courses as $course) {
                TrainingEnrollment::create([
                    'user_id' => $trainee->id,
                    'training_course_id' => $course->id,
                    'assigned_by' => $request->user()->id,
                    'assigned_at' => now(),
                    'target_completion_date' => $validated['target_completion_date'] ?? null,
                    'status' => TrainingEnrollment::STATUS_ACTIVE,
                    'notes' => $validated['notes'] ?? null,
                ]);
            }
        });

        return redirect()
            ->route('admin.training.enrollments')
            ->with('success', count($courses) > 1
                ? 'Trainee enrolled in ' . count($courses) . ' courses successfully.'
                : 'Trainee enrolled successfully.');
    }

    /**
     * View individual trainee learning progress for an enrollment.
     */
    public function show(TrainingEnrollment $enrollment): View
    {
        $enrollment->load(['user', 'course', 'assignedBy']);

        $course = $enrollment->course;
        $trainee = $enrollment->user;

        $completedLessonIds = $this->progressService->completedLessonIdsForUser($trainee);
        $courseProgress = $this->progressService->courseProgress($trainee, $course, $completedLessonIds);

        $modules = $course->publishedModules()
            ->with(['publishedLessons'])
            ->get()
            ->map(function ($module) use ($trainee, $completedLessonIds) {
                $module->progress_stats = $this->progressService->moduleProgress($trainee, $module, $completedLessonIds);
                return $module;
            });

        return view('admin.training.enrollments.show', compact(
            'enrollment',
            'courseProgress',
            'modules',
            'completedLessonIds'
        ));
    }

    /**
     * Show edit form for an enrollment.
     */
    public function edit(TrainingEnrollment $enrollment): View
    {
        $enrollment->load(['user', 'course']);

        return view('admin.training.enrollments.edit', compact('enrollment'));
    }

    /**
     * Update enrollment status, target completion date, or administrative notes.
     */
    public function update(Request $request, TrainingEnrollment $enrollment): RedirectResponse
    {
        $validated = $request->validate([
            'status' => ['required', Rule::in(array_keys(TrainingEnrollment::STATUSES))],
            'target_completion_date' => ['nullable', 'date'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ]);

        if ($validated['status'] === TrainingEnrollment::STATUS_ACTIVE && ! $enrollment->isActive()) {
            $this->ensureCanActivate($enrollment);
        }

        DB::transaction(function () use ($enrollment, $validated) {
            $completedAt = $enrollment->completed_at;
            if ($validated['status'] === TrainingEnrollment::STATUS_COMPLETED) {
                $completedAt = $completedAt ?? now();
            } elseif ($validated['status'] === TrainingEnrollment::STATUS_ACTIVE) {
                $completedAt = null;
            }

            $enrollment->update([
                'status' => $validated['status'],
                'target_completion_date' => $validated['target_completion_date'] ?? null,
                'completed_at' => $completedAt,
                'notes' => $validated['notes'] ?? null,
            ]);
        });

        return redirect()
            ->route('admin.training.enrollments.show', $enrollment)
            ->with('success', 'Enrollment updated successfully.');
    }

    /**
     * Cancel an enrollment while preserving historical record.
     */
    public function cancel(TrainingEnrollment $enrollment): RedirectResponse
    {
        if ($enrollment->isCancelled()) {
            return back()->with('success', 'Enrollment is already cancelled.');
        }

        $enrollment->update([
            'status' => TrainingEnrollment::STATUS_CANCELLED,
        ]);

        return back()->with('success', 'Enrollment cancelled.');
    }

    /**
     * Reactivate an eligible cancelled enrollment.
     */
    public function reactivate(TrainingEnrollment $enrollment): RedirectResponse
    {
        if (! $enrollment->isCancelled()) {
            return back()->with('error', 'Only cancelled enrollments can be reactivated.');
        }

        $this->ensureCanActivate($enrollment);

        $enrollment->update([
            'status' => TrainingEnrollment::STATUS_ACTIVE,
            'completed_at' => null,
        ]);

        return back()->with('success', 'Enrollment reactivated.');
    }

    protected function ensureCanActivate(TrainingEnrollment $enrollment): void
    {
        $course = $enrollment->course;
        if (! $course || ! $course->isPublished() || ! $course->hasPublishedCurriculum()) {
            throw ValidationException::withMessages([
                'status' => 'Cannot activate enrollment because the course is not published with a usable curriculum.',
            ]);
        }

        $duplicateActive = TrainingEnrollment::query()
            ->where('user_id', $enrollment->user_id)
            ->where('training_course_id', $enrollment->training_course_id)
            ->where('status', TrainingEnrollment::STATUS_ACTIVE)
            ->where('id', '!=', $enrollment->id)
            ->exists();

        if ($duplicateActive) {
            throw ValidationException::withMessages([
                'status' => 'This trainee already has another active enrollment for this course.',
            ]);
        }
    }

    protected function eligibleCoursesQuery()
    {
        return TrainingCourse::query()
            ->published()
            ->whereHas('modules', function ($mq) {
                $mq->where('status', TrainingCourse::STATUS_PUBLISHED)
                    ->whereHas('lessons', function ($lq) {
                        $lq->where('status', TrainingCourse::STATUS_PUBLISHED);
                    });
            })
            ->orderBy('sort_order')
            ->orderBy('title');
    }
}
