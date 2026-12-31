<?php

use App\Http\Controllers\Admin\AssignmentController as AdminAssignmentController;
use App\Http\Controllers\Admin\CourseController as AdminCourseController;
use App\Http\Controllers\Admin\EnrollmentController as AdminEnrollmentController;
use App\Http\Controllers\Admin\LessonController as AdminLessonController;
use App\Http\Controllers\Admin\ModuleController as AdminModuleController;
use App\Http\Controllers\Admin\QuizController as AdminQuizController;
use App\Http\Controllers\Admin\ReportController as AdminReportController;
use App\Http\Controllers\Admin\SubmissionReviewController as AdminSubmissionReviewController;
use App\Http\Controllers\Admin\TraineeController as AdminTraineeController;
use App\Http\Controllers\Admin\TrainingController as AdminTrainingController;
use App\Http\Controllers\Trainee\AssignmentController as TraineeAssignmentController;
use App\Http\Controllers\Trainee\LearningController as TraineeLearningController;
use App\Http\Controllers\Trainee\PortalController as TraineePortalController;
use App\Http\Controllers\Trainee\ProfileController as TraineeProfileController;
use App\Http\Controllers\Trainee\QuizController as TraineeQuizController;
use Illuminate\Support\Facades\Route;

Route::middleware('auth')->group(function () {
    // Admin Training Management Portal
    Route::prefix('admin/training')
        ->name('admin.training.')
        ->middleware(['role_or_permission:Admin|manage training'])
        ->group(function () {
            Route::get('/', [AdminTrainingController::class, 'overview'])->name('index');
            Route::get('/trainees', [AdminTraineeController::class, 'index'])->name('trainees');
            Route::get('/trainees/create', [AdminTraineeController::class, 'create'])->name('trainees.create');
            Route::post('/trainees', [AdminTraineeController::class, 'store'])->name('trainees.store');
            Route::get('/trainees/{trainee}/edit', [AdminTraineeController::class, 'edit'])->name('trainees.edit');
            Route::put('/trainees/{trainee}', [AdminTraineeController::class, 'update'])->name('trainees.update');
            Route::get('/reports', [AdminReportController::class, 'index'])->name('reports');

            // Enrollments CRUD & Progress Inspection
            Route::get('/enrollments', [AdminEnrollmentController::class, 'index'])->name('enrollments');
            Route::get('/enrollments/create', [AdminEnrollmentController::class, 'create'])->name('enrollments.create');
            Route::post('/enrollments', [AdminEnrollmentController::class, 'store'])->name('enrollments.store');
            Route::get('/enrollments/{enrollment}', [AdminEnrollmentController::class, 'show'])->name('enrollments.show');
            Route::get('/enrollments/{enrollment}/edit', [AdminEnrollmentController::class, 'edit'])->name('enrollments.edit');
            Route::put('/enrollments/{enrollment}', [AdminEnrollmentController::class, 'update'])->name('enrollments.update');
            Route::patch('/enrollments/{enrollment}/cancel', [AdminEnrollmentController::class, 'cancel'])->name('enrollments.cancel');
            Route::patch('/enrollments/{enrollment}/reactivate', [AdminEnrollmentController::class, 'reactivate'])->name('enrollments.reactivate');

            // Assignments CRUD
            Route::prefix('/assignments')->name('assignments.')->group(function () {
                Route::get('/', [AdminAssignmentController::class, 'index'])->name('index');
                Route::get('/create', [AdminAssignmentController::class, 'create'])->name('create');
                Route::post('/', [AdminAssignmentController::class, 'store'])->name('store');
                Route::get('/{assignment}', [AdminAssignmentController::class, 'show'])->name('show');
                Route::get('/{assignment}/edit', [AdminAssignmentController::class, 'edit'])->name('edit');
                Route::put('/{assignment}', [AdminAssignmentController::class, 'update'])->name('update');
                Route::patch('/{assignment}/toggle-publish', [AdminAssignmentController::class, 'togglePublish'])->name('toggle-publish');
                Route::delete('/{assignment}', [AdminAssignmentController::class, 'destroy'])->name('destroy');
            });

            // Submissions & Reviews
            Route::prefix('/submissions')->name('submissions.')->group(function () {
                Route::get('/', [AdminSubmissionReviewController::class, 'index'])->name('index');
                Route::get('/{submission}', [AdminSubmissionReviewController::class, 'show'])->name('show');
                Route::post('/{submission}/evaluate', [AdminSubmissionReviewController::class, 'evaluate'])->name('evaluate');
                Route::get('/{submission}/download', [AdminSubmissionReviewController::class, 'download'])->name('download');
            });

            // Quiz management and attempt review
            Route::prefix('/quizzes')->name('quizzes.')->group(function () {
                Route::get('/', [AdminQuizController::class, 'index'])->name('index');
                Route::get('/courses/{course}', [AdminQuizController::class, 'course'])->name('course');
                Route::post('/chapters/{course}/{module}/{lesson}', [AdminQuizController::class, 'createChapterQuiz'])->name('chapters.store');
                Route::get('/create', [AdminQuizController::class, 'create'])->name('create');
                Route::post('/', [AdminQuizController::class, 'store'])->name('store');
                Route::get('/{quiz}', [AdminQuizController::class, 'show'])->name('show');
                Route::get('/{quiz}/edit', [AdminQuizController::class, 'edit'])->name('edit');
                Route::put('/{quiz}', [AdminQuizController::class, 'update'])->name('update');
                Route::patch('/{quiz}/toggle-publish', [AdminQuizController::class, 'togglePublish'])->name('toggle-publish');
                Route::get('/{quiz}/preview', [AdminQuizController::class, 'preview'])->name('preview');
                Route::delete('/{quiz}', [AdminQuizController::class, 'destroy'])->name('destroy');
                Route::post('/{quiz}/questions', [AdminQuizController::class, 'storeQuestion'])->name('questions.store');
                Route::put('/{quiz}/questions/{question}', [AdminQuizController::class, 'updateQuestion'])->name('questions.update');
                Route::post('/{quiz}/questions/reorder', [AdminQuizController::class, 'reorderQuestions'])->name('questions.reorder');
                Route::delete('/{quiz}/questions/{question}', [AdminQuizController::class, 'destroyQuestion'])->name('questions.destroy');
            });
            Route::get('/quiz-attempts/{attempt}', [AdminSubmissionReviewController::class, 'showQuizAttempt'])->name('quiz-attempts.show');
            Route::post('/quiz-attempts/{attempt}/evaluate', [AdminSubmissionReviewController::class, 'evaluateQuizAttempt'])->name('quiz-attempts.evaluate');

            // Courses CRUD & Ordering
            Route::get('/courses', [AdminCourseController::class, 'index'])->name('courses');
            Route::get('/courses/create', [AdminCourseController::class, 'create'])->name('courses.create');
            Route::post('/courses', [AdminCourseController::class, 'store'])->name('courses.store');
            Route::post('/courses/reorder', [AdminCourseController::class, 'reorder'])->name('courses.reorder');
            Route::get('/courses/{course}', [AdminCourseController::class, 'show'])->name('courses.show');
            Route::get('/courses/{course}/edit', [AdminCourseController::class, 'edit'])->name('courses.edit');
            Route::put('/courses/{course}', [AdminCourseController::class, 'update'])->name('courses.update');
            Route::patch('/courses/{course}/toggle-publish', [AdminCourseController::class, 'togglePublish'])->name('courses.toggle-publish');
            Route::get('/courses/{course}/preview', [AdminCourseController::class, 'preview'])->name('courses.preview');
            Route::delete('/courses/{course}', [AdminCourseController::class, 'destroy'])->name('courses.destroy');

            // Modules CRUD & Ordering (Nested under Course)
            Route::prefix('/courses/{course}/modules')->name('courses.modules.')->group(function () {
                Route::get('/create', [AdminModuleController::class, 'create'])->name('create');
                Route::post('/', [AdminModuleController::class, 'store'])->name('store');
                Route::post('/reorder', [AdminModuleController::class, 'reorder'])->name('reorder');
                Route::get('/{module}', [AdminModuleController::class, 'show'])->name('show');
                Route::get('/{module}/edit', [AdminModuleController::class, 'edit'])->name('edit');
                Route::put('/{module}', [AdminModuleController::class, 'update'])->name('update');
                Route::patch('/{module}/toggle-publish', [AdminModuleController::class, 'togglePublish'])->name('toggle-publish');
                Route::delete('/{module}', [AdminModuleController::class, 'destroy'])->name('destroy');

                // Lessons CRUD & Ordering (Nested under Module)
                Route::prefix('/{module}/lessons')->name('lessons.')->group(function () {
                    Route::get('/create', [AdminLessonController::class, 'create'])->name('create');
                    Route::post('/', [AdminLessonController::class, 'store'])->name('store');
                    Route::post('/reorder', [AdminLessonController::class, 'reorder'])->name('reorder');
                    Route::get('/{lesson}/edit', [AdminLessonController::class, 'edit'])->name('edit');
                    Route::put('/{lesson}', [AdminLessonController::class, 'update'])->name('update');
                    Route::get('/{lesson}/preview', [AdminLessonController::class, 'preview'])->name('preview');
                    Route::patch('/{lesson}/toggle-publish', [AdminLessonController::class, 'togglePublish'])->name('toggle-publish');
                    Route::delete('/{lesson}', [AdminLessonController::class, 'destroy'])->name('destroy');
                });
            });
        });

    // Trainee Learning Portal
    Route::prefix('training')
        ->name('training.')
        ->middleware(['role:Trainee'])
        ->group(function () {
            Route::get('/dashboard', [TraineePortalController::class, 'dashboard'])->name('dashboard');
            Route::get('/my-courses', [TraineePortalController::class, 'myCourses'])->name('my-courses');
            Route::get('/my-courses/{course}', [TraineeLearningController::class, 'showCourse'])->name('my-courses.show');
            Route::get('/my-courses/{course}/continue', [TraineeLearningController::class, 'continueCourse'])->name('my-courses.continue');
            Route::get('/my-courses/{course}/lessons/{lesson}', [TraineeLearningController::class, 'showLesson'])->name('my-courses.lesson');
            Route::post('/my-courses/{course}/lessons/{lesson}/complete', [TraineeLearningController::class, 'completeLesson'])->name('my-courses.lesson.complete');

            // Trainee Assignments
            Route::get('/my-courses/{course}/assignments/{assignment}', [TraineeAssignmentController::class, 'show'])->name('my-courses.assignments.show');
            Route::post('/my-courses/{course}/assignments/{assignment}/submit', [TraineeAssignmentController::class, 'submit'])->name('my-courses.assignments.submit');
            Route::get('/my-courses/{course}/assignments/{assignment}/submissions/{submission}/download', [TraineeAssignmentController::class, 'downloadSubmission'])->name('my-courses.assignments.download');

            // Chapter-based trainee quizzes
            Route::get('/quizzes', [TraineeQuizController::class, 'index'])->name('quizzes.index');
            Route::get('/quizzes/{course}', [TraineeQuizController::class, 'course'])->name('quizzes.course');
            Route::get('/my-courses/{course}/quizzes/{quiz}', [TraineeQuizController::class, 'show'])->name('my-courses.quizzes.show');
            Route::post('/my-courses/{course}/quizzes/{quiz}/start', [TraineeQuizController::class, 'start'])->name('my-courses.quizzes.start');
            Route::get('/my-courses/{course}/quizzes/{quiz}/attempts/{attempt}', [TraineeQuizController::class, 'attempt'])->name('my-courses.quizzes.attempt');
            Route::post('/my-courses/{course}/quizzes/{quiz}/attempts/{attempt}/submit', [TraineeQuizController::class, 'submit'])->name('my-courses.quizzes.submit');
            Route::get('/my-courses/{course}/quizzes/{quiz}/attempts/{attempt}/result', [TraineeQuizController::class, 'result'])->name('my-courses.quizzes.result');

            Route::get('/my-progress', [TraineePortalController::class, 'myProgress'])->name('my-progress');
            Route::get('/profile', [TraineeProfileController::class, 'edit'])->name('profile.edit');
            Route::patch('/profile', [TraineeProfileController::class, 'update'])->name('profile.update');
        });
});
