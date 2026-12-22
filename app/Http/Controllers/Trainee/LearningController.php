<?php

namespace App\Http\Controllers\Trainee;

use App\Http\Controllers\Controller;
use App\Models\TrainingAssignmentSubmission;
use App\Models\TrainingCourse;
use App\Models\TrainingEnrollment;
use App\Models\TrainingLesson;
use App\Models\TrainingQuizAttempt;
use App\Models\User;
use App\Services\TrainingProgressService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class LearningController extends Controller
{
    public function __construct(protected TrainingProgressService $progressService)
    {
    }

    /**
     * Ensure the trainee has a visible enrollment and the course is published.
     */
    protected function authorizeCourseAccess(User $user, TrainingCourse $course): TrainingEnrollment
    {
        abort_unless($course->isPublished(), 403, 'This course is not available.');

        $enrollment = TrainingEnrollment::query()
            ->visibleToTrainee()
            ->where('user_id', $user->id)
            ->where('training_course_id', $course->id)
            ->first();

        abort_unless($enrollment !== null, 403, 'You are not enrolled in this course.');

        return $enrollment;
    }

    /**
     * Ensure the lesson is published and belongs to a published module of the given course.
     */
    protected function ensurePublishedLessonInCourse(TrainingCourse $course, TrainingLesson $lesson): void
    {
        $lesson->loadMissing('module');

        abort_unless(
            $lesson->isPublished()
            && $lesson->module !== null
            && $lesson->module->isPublished()
            && (int) $lesson->module->training_course_id === (int) $course->id,
            404
        );
    }

    /**
     * Display the Course Learning overview & curriculum page.
     */
    public function showCourse(Request $request, TrainingCourse $course): View
    {
        $user = $request->user();
        $enrollment = $this->authorizeCourseAccess($user, $course);

        $completedLessonIds = $this->progressService->completedLessonIdsForUser($user);
        $courseProgress = $this->progressService->courseProgress($user, $course, $completedLessonIds);
        $continueLesson = $this->progressService->resolveContinueLesson($user, $course);

        $modules = $course->publishedModules()
            ->with(['publishedLessons'])
            ->get()
            ->map(function ($module) use ($user, $completedLessonIds) {
                $module->progress_stats = $this->progressService->moduleProgress($user, $module, $completedLessonIds);
                return $module;
            });

        $assignments = $course->assignments()->published()->with(['module', 'lesson'])->get();
        $quizzes = $course->quizzes()->published()->with(['module', 'lesson'])->withCount('questions')->get();
        $quizAttemptsByQuiz = $quizzes->isNotEmpty()
            ? TrainingQuizAttempt::query()
                ->where('user_id', $user->id)
                ->whereIn('training_quiz_id', $quizzes->pluck('id')->all())
                ->orderByDesc('attempt_number')
                ->get()
                ->groupBy('training_quiz_id')
            : collect();

        return view('trainee.learn.course', compact(
            'course',
            'enrollment',
            'modules',
            'courseProgress',
            'completedLessonIds',
            'continueLesson',
            'assignments',
            'quizzes',
            'quizAttemptsByQuiz'
        ));
    }

    /**
     * Continue Learning: resume from last accessed incomplete lesson or first available lesson.
     */
    public function continueCourse(Request $request, TrainingCourse $course): RedirectResponse
    {
        $user = $request->user();
        $this->authorizeCourseAccess($user, $course);

        $lesson = $this->progressService->resolveContinueLesson($user, $course);

        if ($lesson) {
            return redirect()->route('training.my-courses.lesson', [$course, $lesson]);
        }

        return redirect()
            ->route('training.my-courses.show', $course)
            ->with('status', 'course-completed');
    }

    /**
     * Display the dedicated Lesson Learning page.
     */
    public function showLesson(Request $request, TrainingCourse $course, TrainingLesson $lesson): View
    {
        $user = $request->user();
        $enrollment = $this->authorizeCourseAccess($user, $course);
        $this->ensurePublishedLessonInCourse($course, $lesson);

        $lessonProgress = $this->progressService->recordLessonAccess($user, $lesson);
        $completedLessonIds = $this->progressService->completedLessonIdsForUser($user);
        $courseProgress = $this->progressService->courseProgress($user, $course, $completedLessonIds);

        $modules = $course->publishedModules()
            ->with(['publishedLessons'])
            ->get()
            ->map(function ($module) use ($user, $completedLessonIds) {
                $module->progress_stats = $this->progressService->moduleProgress($user, $module, $completedLessonIds);
                return $module;
            });

        $orderedLessons = $this->progressService->orderedPublishedLessons($course);
        $currentIndex = $orderedLessons->search(fn (TrainingLesson $item) => $item->id === $lesson->id);
        $previousLesson = ($currentIndex !== false && $currentIndex > 0) ? $orderedLessons->get($currentIndex - 1) : null;
        $nextLesson = ($currentIndex !== false && $currentIndex < $orderedLessons->count() - 1) ? $orderedLessons->get($currentIndex + 1) : null;

        $isCompleted = $completedLessonIds->contains($lesson->id);

        $linkedAssignments = $lesson->assignments()
            ->published()
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();

        $submissionsByAssignment = $linkedAssignments->isNotEmpty()
            ? TrainingAssignmentSubmission::query()
                ->where('user_id', $user->id)
                ->whereIn('training_assignment_id', $linkedAssignments->pluck('id')->all())
                ->orderByDesc('attempt_number')
                ->get()
                ->groupBy('training_assignment_id')
            : collect();

        $linkedQuizzes = $lesson->quizzes()
            ->published()
            ->withCount('questions')
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();

        $attemptsByQuiz = $linkedQuizzes->isNotEmpty()
            ? TrainingQuizAttempt::query()
                ->where('user_id', $user->id)
                ->whereIn('training_quiz_id', $linkedQuizzes->pluck('id')->all())
                ->orderByDesc('attempt_number')
                ->get()
                ->groupBy('training_quiz_id')
            : collect();

        return view('trainee.learn.lesson', compact(
            'course',
            'enrollment',
            'lesson',
            'lessonProgress',
            'modules',
            'courseProgress',
            'completedLessonIds',
            'previousLesson',
            'nextLesson',
            'isCompleted',
            'linkedAssignments',
            'submissionsByAssignment',
            'linkedQuizzes',
            'attemptsByQuiz'
        ));
    }

    /**
     * Mark a published lesson as complete for the authenticated trainee.
     */
    public function completeLesson(Request $request, TrainingCourse $course, TrainingLesson $lesson): RedirectResponse
    {
        $user = $request->user();
        $this->authorizeCourseAccess($user, $course);
        $this->ensurePublishedLessonInCourse($course, $lesson);

        $this->progressService->markLessonComplete($user, $course, $lesson);

        return redirect()
            ->route('training.my-courses.lesson', [$course, $lesson])
            ->with('success', 'Lesson marked as complete.');
    }
}
