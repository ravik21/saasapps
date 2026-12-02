<x-trainee-layout>
    <x-slot name="header">
        <h1 class="editorial-title mb-0" style="font-family: var(--font-serif-display); font-size: 1.75rem; font-weight: 400; color: #111827; letter-spacing: -0.025em; line-height: 1.2;">
            {{ __('Learning Dashboard') }}
        </h1>
    </x-slot>

    <div class="py-3 w-100">
        <!-- Welcome Learning Banner -->
        <div class="dashboard-hero-panel rounded-4 p-4 p-lg-5 mb-4 position-relative overflow-hidden" style="background-color: #18181B !important; border: 1px solid rgba(255, 255, 255, 0.08) !important;">
            <div class="row align-items-center g-4">
                <div class="col-lg-8" style="min-width: 0;">
                    <span class="dashboard-kicker mb-3">
                        SAASAPPS LEARNING PORTAL
                    </span>
                    <h2 class="editorial-title text-white mb-2" style="font-family: var(--font-serif-display) !important; font-size: clamp(26px, 2.6vw, 36px) !important; font-weight: 400 !important; line-height: 1.15 !important; letter-spacing: -0.025em !important; color: #FFFFFF !important;">
                        Welcome back, {{ $user->name }}
                    </h2>
                    <p class="mb-4" style="font-size: 14px; line-height: 1.55; color: #A1A1AA; max-width: 560px;">
                        Track your assigned courses, monitor lesson progress, and stay on schedule with your training milestones.
                    </p>
                    <div class="d-flex flex-wrap gap-2.5">
                        @if ($continueEnrollment)
                            <a href="{{ route('training.my-courses.continue', $continueEnrollment->course) }}" class="btn-primary-pill text-nowrap" style="background-color: #FFFFFF !important; color: #0F172A !important; border-color: #FFFFFF !important; font-weight: 600; padding: 8px 20px !important;">
                                <span>Continue Learning</span>
                            </a>
                        @endif
                        <a href="{{ route('training.my-courses') }}" class="btn-action-edit text-nowrap" style="background-color: rgba(255, 255, 255, 0.08) !important; color: #F8FAFC !important; border-color: rgba(255, 255, 255, 0.2) !important; padding: 8px 20px !important; font-size: 13px !important;">
                            <span>Browse My Courses</span>
                        </a>
                        <a href="{{ route('training.my-progress') }}" class="btn-action-edit text-nowrap" style="background-color: rgba(255, 255, 255, 0.08) !important; color: #F8FAFC !important; border-color: rgba(255, 255, 255, 0.2) !important; padding: 8px 20px !important; font-size: 13px !important;">
                            <span>View My Progress</span>
                        </a>
                    </div>
                </div>

                <!-- Overall Learning Progress Highlight -->
                <div class="col-lg-4" style="min-width: 0;">
                    <div class="rounded-3 p-4" style="background: rgba(255, 255, 255, 0.05); border: 1px solid rgba(255, 255, 255, 0.1);">
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <span class="text-uppercase fw-semibold" style="font-size: 11px; letter-spacing: 0.08em; color: #A1A1AA;">
                                Overall Progress
                            </span>
                            <span class="fw-semibold text-white" style="font-size: 14px;">
                                {{ $overallProgress }}%
                            </span>
                        </div>
                        <div class="progress mb-3" style="height: 8px; background-color: rgba(255, 255, 255, 0.12); border-radius: 999px;">
                            <div class="progress-bar" role="progressbar" style="width: {{ $overallProgress }}%; background-color: #FFFFFF; border-radius: 999px;" aria-valuenow="{{ $overallProgress }}" aria-valuemin="0" aria-valuemax="100"></div>
                        </div>
                        <div class="d-flex justify-content-between" style="font-size: 12px; color: #A1A1AA;">
                            <span>{{ $completedLessons }} lessons completed</span>
                            <span>{{ $pendingLessons }} pending</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Learning KPI Cards -->
        <div class="row g-3 mb-4">
            <div class="col-sm-6 col-xl-3" style="min-width: 0;">
                <div class="admin-card p-4 h-100 d-flex flex-column justify-content-between">
                    <div>
                        <span class="text-muted fw-medium d-block mb-2" style="font-size: 13px; color: #64748B !important;">Assigned Courses</span>
                        <div class="editorial-title text-dark mb-1" style="font-family: var(--font-serif-display); font-size: 2.15rem; font-weight: 400; color: #0F172A !important;">
                            {{ $totalAssigned }}
                        </div>
                    </div>
                    <div class="text-muted small mt-2" style="font-size: 12px; color: #64748B !important;">
                        Courses assigned to your account
                    </div>
                </div>
            </div>

            <div class="col-sm-6 col-xl-3" style="min-width: 0;">
                <div class="admin-card p-4 h-100 d-flex flex-column justify-content-between">
                    <div>
                        <span class="text-muted fw-medium d-block mb-2" style="font-size: 13px; color: #64748B !important;">Courses In Progress</span>
                        <div class="editorial-title text-dark mb-1" style="font-family: var(--font-serif-display); font-size: 2.15rem; font-weight: 400; color: #0F172A !important;">
                            {{ $coursesInProgress }}
                        </div>
                    </div>
                    <div class="text-muted small mt-2" style="font-size: 12px; color: #64748B !important;">
                        Currently active courses
                    </div>
                </div>
            </div>

            <div class="col-sm-6 col-xl-3" style="min-width: 0;">
                <div class="admin-card p-4 h-100 d-flex flex-column justify-content-between">
                    <div>
                        <span class="text-muted fw-medium d-block mb-2" style="font-size: 13px; color: #64748B !important;">Completed Courses</span>
                        <div class="editorial-title text-dark mb-1" style="font-family: var(--font-serif-display); font-size: 2.15rem; font-weight: 400; color: #0F172A !important;">
                            {{ $completedCourses }}
                        </div>
                    </div>
                    <div class="text-muted small mt-2" style="font-size: 12px; color: #64748B !important;">
                        Courses finished 100%
                    </div>
                </div>
            </div>

            <div class="col-sm-6 col-xl-3" style="min-width: 0;">
                <div class="admin-card p-4 h-100 d-flex flex-column justify-content-between">
                    <div>
                        <span class="text-muted fw-medium d-block mb-2" style="font-size: 13px; color: #64748B !important;">Overall Progress</span>
                        <div class="editorial-title text-dark mb-1" style="font-family: var(--font-serif-display); font-size: 2.15rem; font-weight: 400; color: #0F172A !important;">
                            {{ $overallProgress }}%
                        </div>
                    </div>
                    <div class="text-muted small mt-2" style="font-size: 12px; color: #64748B !important;">
                        {{ $completedLessons }} completed &middot; {{ $pendingLessons }} pending
                    </div>
                </div>
            </div>
        </div>

        <!-- Continue Learning & Target Dates -->
        <div class="row g-4">
            <!-- Continue Learning / Recently Accessed -->
            <div class="col-lg-7" style="min-width: 0;">
                <div class="admin-card h-100">
                    <div class="admin-card-header d-flex justify-content-between align-items-center">
                        <div>
                            <h2 class="editorial-title mb-1" style="font-size: 1.25rem; letter-spacing: -0.02em;">
                                Continue Learning
                            </h2>
                            <p class="mb-0 text-muted" style="font-size: 12.5px; color: #64748B !important;">
                                Pick up where you left off in your assigned courses
                            </p>
                        </div>
                    </div>
                    <div class="p-4">
                        @if ($continueEnrollment)
                            @php
                                $cStats = $continueEnrollment->progress_stats;
                                $course = $continueEnrollment->course;
                            @endphp
                            <div class="p-3 rounded-3 border mb-3" style="border-color: #E2E8F0 !important; background-color: #FAFBFC;">
                                <div class="d-flex flex-wrap justify-content-between align-items-start gap-2 mb-2">
                                    <div>
                                        <span class="badge-count-pill mb-1" style="font-size: 11px;">{{ $course->technology }}</span>
                                        <h3 class="editorial-title mb-0" style="font-size: 1.2rem; color: #0F172A;">{{ $course->title }}</h3>
                                    </div>
                                    <span class="fw-semibold" style="font-size: 13px; color: #0F172A;">{{ $cStats['percentage'] }}%</span>
                                </div>
                                <div class="progress mb-3" style="height: 6px; background-color: #E2E8F0; border-radius: 999px;">
                                    <div class="progress-bar bg-dark" style="width: {{ $cStats['percentage'] }}%; border-radius: 999px;"></div>
                                </div>
                                <div class="d-flex flex-wrap justify-content-between align-items-center gap-2">
                                    <span style="font-size: 12.5px; color: #64748B;">
                                        {{ $cStats['completed_lessons'] }} of {{ $cStats['total_lessons'] }} lessons completed
                                    </span>
                                    <a href="{{ route('training.my-courses.continue', $course) }}" class="btn-primary-pill" style="padding: 6px 16px !important; font-size: 12.5px !important;">
                                        Continue Learning &rarr;
                                    </a>
                                </div>
                            </div>

                            @if ($recentCourses->isNotEmpty())
                                <h4 class="text-uppercase fw-semibold mb-2" style="font-size: 11px; letter-spacing: 0.06em; color: #64748B;">Recently Accessed</h4>
                                @foreach ($recentCourses as $recent)
                                    <div class="d-flex justify-content-between align-items-center py-2 {{ !$loop->last ? 'border-bottom' : '' }}" style="border-color: #F1F5F9 !important;">
                                        <a href="{{ route('training.my-courses.show', $recent->course) }}" class="fw-medium text-decoration-none" style="font-size: 13.5px; color: #0F172A;">
                                            {{ $recent->course->title }}
                                        </a>
                                        <span class="badge-count-pill" style="font-size: 11px;">{{ $recent->progress_stats['percentage'] }}%</span>
                                    </div>
                                @endforeach
                            @endif
                        @else
                            <div class="text-center py-4">
                                <h3 class="editorial-title mb-1" style="font-size: 1.15rem; color: #0F172A;">No courses assigned yet</h3>
                                <p class="text-muted mx-auto mb-3" style="font-size: 13px; max-width: 420px; color: #64748B !important;">
                                    Once your administrator assigns a training course to your account, your Continue Learning shortcut will appear here.
                                </p>
                                <a href="{{ route('training.my-courses') }}" class="btn-action-edit">
                                    <span>Go to My Courses</span>
                                </a>
                            </div>
                        @endif
                    </div>
                </div>
            </div>

            <!-- Upcoming Target Completion Dates -->
            <div class="col-lg-5" style="min-width: 0;">
                <div class="admin-card h-100">
                    <div class="admin-card-header">
                        <h2 class="editorial-title mb-1" style="font-size: 1.25rem; letter-spacing: -0.02em;">
                            Target Completion Dates
                        </h2>
                        <p class="mb-0 text-muted" style="font-size: 12.5px; color: #64748B !important;">
                            Upcoming deadlines when configured for your courses
                        </p>
                    </div>
                    <div class="p-4">
                        @forelse ($upcomingTargets as $target)
                            <div class="d-flex justify-content-between align-items-center py-2.5 {{ !$loop->last ? 'border-bottom' : '' }}" style="border-color: #F1F5F9 !important;">
                                <div class="min-w-0">
                                    <a href="{{ route('training.my-courses.show', $target->course) }}" class="fw-semibold text-decoration-none d-block text-truncate" style="font-size: 13.5px; color: #0F172A;">
                                        {{ $target->course->title }}
                                    </a>
                                    <span style="font-size: 12px; color: #64748B;">{{ $target->progress_stats['percentage'] }}% complete</span>
                                </div>
                                <span class="badge-count-pill flex-shrink-0" style="font-size: 11px;">
                                    {{ $target->target_completion_date->format('M d, Y') }}
                                </span>
                            </div>
                        @empty
                            <div class="text-center py-4">
                                <p class="fw-medium mb-1" style="font-size: 13.5px; color: #0F172A;">No upcoming target dates</p>
                                <p class="text-muted mb-0" style="font-size: 12.5px; color: #64748B !important;">
                                    Target completion dates will appear here when configured on assigned courses.
                                </p>
                            </div>
                        @endforelse
                    </div>
                </div>
            </div>
        </div>
    </div>
</x-trainee-layout>
