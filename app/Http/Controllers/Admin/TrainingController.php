<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Admin\Concerns\ManagesTrainingCurriculum;
use App\Http\Controllers\Controller;
use App\Models\TrainingCourse;
use App\Models\TrainingEnrollment;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;

class TrainingController extends Controller
{
    use ManagesTrainingCurriculum;

    /**
     * Display the Admin Training Overview dashboard.
     */
    public function overview(): View
    {
        $totalTrainees = $this->traineesQuery()->count();
        $recentTrainees = $this->traineesQuery()->latest()->take(5)->get();

        $totalCourses = Schema::hasTable('training_courses')
            ? TrainingCourse::count()
            : 0;

        $hasEnrollmentsTable = Schema::hasTable('training_enrollments');
        $activeEnrollments = $hasEnrollmentsTable
            ? TrainingEnrollment::active()->count()
            : 0;
        $completedCourses = $hasEnrollmentsTable
            ? TrainingEnrollment::completed()->count()
            : 0;

        $stats = [
            'total_courses' => $totalCourses,
            'total_trainees' => $totalTrainees,
            'active_enrollments' => $activeEnrollments,
            'completed_courses' => $completedCourses,
        ];

        $recentEnrollments = $hasEnrollmentsTable
            ? TrainingEnrollment::with(['user', 'course'])->latest('assigned_at')->take(5)->get()
            : collect();
        $courseActivities = Schema::hasTable('training_courses')
            ? TrainingCourse::withCount(['modules', 'lessons'])->latest('updated_at')->take(5)->get()
            : collect();

        return view('admin.training.overview', compact(
            'stats',
            'recentTrainees',
            'recentEnrollments',
            'courseActivities'
        ));
    }
}
