<x-app-layout>
    <x-slot name="header">
        <h1 class="editorial-title mb-0" style="font-family: var(--font-serif-display); font-size: 1.85rem; font-weight: 400; color: #111827; letter-spacing: -0.025em; line-height: 1.2;">
            {{ __('Training Overview') }}
        </h1>
    </x-slot>

    <div class="py-3 w-100">
        <!-- Breadcrumb & Quick Actions -->
        <div class="d-flex flex-column flex-sm-row justify-content-between align-items-sm-center gap-3 py-2 mb-4">
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb admin-breadcrumb mb-0">
                    <li class="breadcrumb-item">
                        <a href="{{ route('dashboard') }}">Home</a>
                    </li>
                    <li class="breadcrumb-item">Training Management</li>
                    <li class="breadcrumb-item active" aria-current="page">Training Overview</li>
                </ol>
            </nav>
            <div class="d-flex flex-wrap align-items-center gap-2">
                <a href="{{ route('admin.training.courses') }}" class="btn-primary-pill">
                    <span>Manage Courses</span>
                </a>
                <a href="{{ route('admin.training.trainees') }}" class="btn-action-edit" style="padding: 7px 16px !important; font-size: 13px !important;">
                    <span>View Trainees</span>
                </a>
            </div>
        </div>

        <!-- KPI Summary Cards -->
        <div class="row g-3 mb-4">
            <div class="col-sm-6 col-xl-3" style="min-width: 0;">
                <div class="admin-card p-4 h-100 d-flex flex-column justify-content-between">
                    <div>
                        <div class="d-flex align-items-center justify-content-between mb-2">
                            <span class="text-muted fw-medium" style="font-size: 13px; color: #64748B !important;">Total Courses</span>
                            <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" style="color: #94A3B8;">
                                <path d="M4 19.5v-15A2.5 2.5 0 0 1 6.5 2H20v20H6.5a2.5 2.5 0 0 1 0-5H20"></path>
                            </svg>
                        </div>
                        <div class="editorial-title text-dark mb-1" style="font-family: var(--font-serif-display); font-size: 2.25rem; font-weight: 400; line-height: 1.1; letter-spacing: -0.025em; color: #0F172A !important;">
                            {{ $stats['total_courses'] }}
                        </div>
                    </div>
                    <div class="text-muted small mt-2" style="font-size: 12px; color: #64748B !important; line-height: 1.4;">
                        Published &amp; draft training courses
                    </div>
                </div>
            </div>

            <div class="col-sm-6 col-xl-3" style="min-width: 0;">
                <div class="admin-card p-4 h-100 d-flex flex-column justify-content-between">
                    <div>
                        <div class="d-flex align-items-center justify-content-between mb-2">
                            <span class="text-muted fw-medium" style="font-size: 13px; color: #64748B !important;">Total Trainees</span>
                            <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" style="color: #94A3B8;">
                                <path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"></path>
                                <circle cx="9" cy="7" r="4"></circle>
                                <path d="M23 21v-2a4 4 0 0 0-3-3.87"></path>
                                <path d="M16 3.13a4 4 0 0 1 0 7.75"></path>
                            </svg>
                        </div>
                        <div class="editorial-title text-dark mb-1" style="font-family: var(--font-serif-display); font-size: 2.25rem; font-weight: 400; line-height: 1.1; letter-spacing: -0.025em; color: #0F172A !important;">
                            {{ $stats['total_trainees'] }}
                        </div>
                    </div>
                    <div class="text-muted small mt-2" style="font-size: 12px; color: #64748B !important; line-height: 1.4;">
                        Registered learners with Trainee role
                    </div>
                </div>
            </div>

            <div class="col-sm-6 col-xl-3" style="min-width: 0;">
                <div class="admin-card p-4 h-100 d-flex flex-column justify-content-between">
                    <div>
                        <div class="d-flex align-items-center justify-content-between mb-2">
                            <span class="text-muted fw-medium" style="font-size: 13px; color: #64748B !important;">Active Enrollments</span>
                            <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" style="color: #94A3B8;">
                                <path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"></path>
                                <circle cx="9" cy="7" r="4"></circle>
                                <polyline points="16 11 18 13 22 9"></polyline>
                            </svg>
                        </div>
                        <div class="editorial-title text-dark mb-1" style="font-family: var(--font-serif-display); font-size: 2.25rem; font-weight: 400; line-height: 1.1; letter-spacing: -0.025em; color: #0F172A !important;">
                            {{ $stats['active_enrollments'] }}
                        </div>
                    </div>
                    <div class="text-muted small mt-2" style="font-size: 12px; color: #64748B !important; line-height: 1.4;">
                        Ongoing trainee course assignments
                    </div>
                </div>
            </div>

            <div class="col-sm-6 col-xl-3" style="min-width: 0;">
                <div class="admin-card p-4 h-100 d-flex flex-column justify-content-between">
                    <div>
                        <div class="d-flex align-items-center justify-content-between mb-2">
                            <span class="text-muted fw-medium" style="font-size: 13px; color: #64748B !important;">Completed Courses</span>
                            <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" style="color: #94A3B8;">
                                <path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"></path>
                                <polyline points="22 4 12 14.01 9 11.01"></polyline>
                            </svg>
                        </div>
                        <div class="editorial-title text-dark mb-1" style="font-family: var(--font-serif-display); font-size: 2.25rem; font-weight: 400; line-height: 1.1; letter-spacing: -0.025em; color: #0F172A !important;">
                            {{ $stats['completed_courses'] }}
                        </div>
                    </div>
                    <div class="text-muted small mt-2" style="font-size: 12px; color: #64748B !important; line-height: 1.4;">
                        Courses finished by trainees
                    </div>
                </div>
            </div>
        </div>

        <!-- Overview Lists -->
        <div class="row g-4">
            <!-- Recently Added Trainees -->
            <div class="col-lg-6" style="min-width: 0;">
                <div class="admin-card h-100">
                    <div class="admin-card-header d-flex justify-content-between align-items-center">
                        <div>
                            <h2 class="editorial-title mb-1" style="font-size: 1.25rem; letter-spacing: -0.02em;">
                                Recently Added Trainees
                            </h2>
                            <p class="mb-0 text-muted" style="font-size: 12.5px; color: #64748B !important;">
                                Latest accounts assigned the Trainee role
                            </p>
                        </div>
                        <a href="{{ route('admin.training.trainees') }}" class="text-decoration-none fw-medium text-nowrap flex-shrink-0" style="font-size: 12.5px; color: #0F172A;">
                            View all &rarr;
                        </a>
                    </div>
                    <div class="p-4">
                        @forelse ($recentTrainees as $trainee)
                            <div class="d-flex align-items-center justify-content-between py-2.5 {{ !$loop->last ? 'border-bottom' : '' }}" style="border-color: #F1F5F9 !important;">
                                <div class="d-flex align-items-center gap-3 min-w-0">
                                    <img src="{{ $trainee->avatar ?: '/images/avatar.png' }}"
                                         alt="{{ $trainee->name }}"
                                         class="rounded-circle object-fit-cover border flex-shrink-0"
                                         style="width: 36px; height: 36px; border-color: #E2E8F0 !important;"
                                         onerror="this.src='/images/avatar.png';">
                                    <div class="min-w-0">
                                        <div class="fw-semibold text-truncate" style="font-size: 13.5px; color: #0F172A;">
                                            {{ $trainee->name }}
                                        </div>
                                        <div class="text-truncate" style="font-size: 12px; color: #64748B;">
                                            {{ $trainee->email }}
                                        </div>
                                    </div>
                                </div>
                                <span class="badge-count-pill flex-shrink-0" style="font-size: 11px;">
                                    {{ $trainee->created_at?->format('M d, Y') }}
                                </span>
                            </div>
                        @empty
                            <div class="text-center py-4">
                                <div class="mx-auto mb-2 d-flex align-items-center justify-content-center rounded-circle" style="width: 44px; height: 44px; background-color: #F8FAFC; border: 1px solid #E2E8F0; color: #64748B;">
                                    <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                                        <path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"></path>
                                        <circle cx="9" cy="7" r="4"></circle>
                                    </svg>
                                </div>
                                <p class="fw-medium mb-1" style="font-size: 13.5px; color: #0F172A;">No trainees added yet</p>
                                <p class="text-muted mb-0" style="font-size: 12.5px; color: #64748B !important;">
                                    Trainee accounts will appear here once assigned the Trainee role.
                                </p>
                            </div>
                        @endforelse
                    </div>
                </div>
            </div>

            <!-- Recent Enrollments -->
            <div class="col-lg-6" style="min-width: 0;">
                <div class="admin-card h-100">
                    <div class="admin-card-header d-flex justify-content-between align-items-center">
                        <div>
                            <h2 class="editorial-title mb-1" style="font-size: 1.25rem; letter-spacing: -0.02em;">
                                Recent Enrollments
                            </h2>
                            <p class="mb-0 text-muted" style="font-size: 12.5px; color: #64748B !important;">
                                Latest trainee course assignments
                            </p>
                        </div>
                        <a href="{{ route('admin.training.enrollments') }}" class="text-decoration-none fw-medium text-nowrap flex-shrink-0" style="font-size: 12.5px; color: #0F172A;">
                            View all &rarr;
                        </a>
                    </div>
                    <div class="p-4">
                        @forelse ($recentEnrollments as $enrollment)
                            <div class="d-flex align-items-center justify-content-between py-2.5 {{ !$loop->last ? 'border-bottom' : '' }}" style="border-color: #F1F5F9 !important;">
                                <div class="min-w-0">
                                    <a href="{{ route('admin.training.enrollments.show', $enrollment) }}" class="fw-semibold text-decoration-none d-block text-truncate" style="font-size: 13.5px; color: #0F172A;">
                                        {{ $enrollment->user?->name }} &rarr; {{ $enrollment->course?->title }}
                                    </a>
                                    <div style="font-size: 12px; color: #64748B;">
                                        Assigned {{ $enrollment->assigned_at?->format('M d, Y') }}
                                    </div>
                                </div>
                                <span class="badge-count-pill flex-shrink-0" style="font-size: 11px;">
                                    {{ ucfirst($enrollment->status) }}
                                </span>
                            </div>
                        @empty
                            <div class="text-center py-4">
                                <div class="mx-auto mb-2 d-flex align-items-center justify-content-center rounded-circle" style="width: 44px; height: 44px; background-color: #F8FAFC; border: 1px solid #E2E8F0; color: #64748B;">
                                    <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                                        <rect x="3" y="4" width="18" height="18" rx="2" ry="2"></rect>
                                        <line x1="16" y1="2" x2="16" y2="6"></line>
                                        <line x1="8" y1="2" x2="8" y2="6"></line>
                                        <line x1="3" y1="10" x2="21" y2="10"></line>
                                    </svg>
                                </div>
                                <p class="fw-medium mb-1" style="font-size: 13.5px; color: #0F172A;">No enrollments yet</p>
                                <p class="text-muted mb-0" style="font-size: 12.5px; color: #64748B !important;">
                                    Course enrollments will appear here once trainees are enrolled.
                                </p>
                            </div>
                        @endforelse
                    </div>
                </div>
            </div>

            <!-- Course Activity -->
            <div class="col-12" style="min-width: 0;">
                <div class="admin-card">
                    <div class="admin-card-header d-flex justify-content-between align-items-center">
                        <div>
                            <h2 class="editorial-title mb-1" style="font-size: 1.25rem; letter-spacing: -0.02em;">
                                Course Activity
                            </h2>
                            <p class="mb-0 text-muted" style="font-size: 12.5px; color: #64748B !important;">
                                Recent module updates, lesson completions, and course milestones
                            </p>
                        </div>
                    </div>
                    <div class="p-4">
                        @forelse ($courseActivities as $course)
                            <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 py-2.5 {{ !$loop->last ? 'border-bottom' : '' }}" style="border-color: #F1F5F9 !important;">
                                <div class="min-w-0">
                                    <a href="{{ route('admin.training.courses.show', $course) }}" class="fw-semibold text-decoration-none" style="font-size: 13.5px; color: #0F172A;">
                                        {{ $course->title }}
                                    </a>
                                    <div style="font-size: 12px; color: #64748B;">
                                        {{ $course->technology }} &middot; {{ $course->modules_count }} {{ Str::plural('module', $course->modules_count) }} &middot; {{ $course->lessons_count }} {{ Str::plural('lesson', $course->lessons_count) }}
                                    </div>
                                </div>
                                <div class="d-flex align-items-center gap-2">
                                    <span class="badge rounded-pill px-2.5 py-1" style="{{ $course->isPublished() ? 'background-color: #ECFDF5; color: #047857; border: 1px solid #A7F3D0;' : 'background-color: #F8FAFC; color: #475569; border: 1px solid #E2E8F0;' }} font-size: 11px;">
                                        {{ ucfirst($course->status) }}
                                    </span>
                                    <span style="font-size: 12px; color: #64748B;">
                                        Updated {{ $course->updated_at?->diffForHumans() }}
                                    </span>
                                </div>
                            </div>
                        @empty
                            <div class="text-center py-4">
                                <div class="mx-auto mb-2 d-flex align-items-center justify-content-center rounded-circle" style="width: 44px; height: 44px; background-color: #F8FAFC; border: 1px solid #E2E8F0; color: #64748B;">
                                    <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                                        <polyline points="22 12 18 12 15 21 9 3 6 12 2 12"></polyline>
                                    </svg>
                                </div>
                                <p class="fw-medium mb-1" style="font-size: 13.5px; color: #0F172A;">No course activity recorded</p>
                                <p class="text-muted mb-0" style="font-size: 12.5px; color: #64748B !important;">
                                    Activity logs will populate automatically once courses and learning tracking are active.
                                </p>
                            </div>
                        @endforelse
                    </div>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
