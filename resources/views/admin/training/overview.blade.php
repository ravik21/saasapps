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
        <div class="row g-3 mb-4 training-kpi-grid">

            <!-- Total Courses -->
            <div class="col-6 col-xl-3">
                <div class="admin-card training-kpi-card training-kpi-blue h-100">
                    <div class="d-flex justify-content-between align-items-center">
                        <div class="training-kpi-icon training-icon-blue">
                            <svg xmlns="http://www.w3.org/2000/svg" width="21" height="21" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M4 19.5v-15A2.5 2.5 0 0 1 6.5 2H20v20H6.5a2.5 2.5 0 0 1 0-5H20" />
                            </svg>
                        </div>
                        <span class="training-kpi-label">COURSES</span>
                    </div>

                    <div class="training-kpi-number">
                        {{ $stats['total_courses'] }}
                    </div>

                    <div class="training-kpi-title">Total Courses</div>

                    <div class="training-kpi-description">
                        Published &amp; draft training courses
                    </div>

                    <div class="training-kpi-bottom training-bottom-blue"></div>
                </div>
            </div>

            <!-- Total Trainees -->
            <div class="col-6 col-xl-3">
                <div class="admin-card training-kpi-card training-kpi-purple h-100">
                    <div class="d-flex justify-content-between align-items-center">
                        <div class="training-kpi-icon training-icon-purple">
                            <svg xmlns="http://www.w3.org/2000/svg" width="21" height="21" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2" />
                                <circle cx="9" cy="7" r="4" />
                                <path d="M23 21v-2a4 4 0 0 0-3-3.87" />
                                <path d="M16 3.13a4 4 0 0 1 0 7.75" />
                            </svg>
                        </div>
                        <span class="training-kpi-label">TRAINEES</span>
                    </div>

                    <div class="training-kpi-number">
                        {{ $stats['total_trainees'] }}
                    </div>

                    <div class="training-kpi-title">Total Trainees</div>

                    <div class="training-kpi-description">
                        Registered learners with Trainee role
                    </div>

                    <div class="training-kpi-bottom training-bottom-purple"></div>
                </div>
            </div>

            <!-- Active Enrollments -->
            <div class="col-6 col-xl-3">
                <div class="admin-card training-kpi-card training-kpi-orange h-100">
                    <div class="d-flex justify-content-between align-items-center">
                        <div class="training-kpi-icon training-icon-orange">
                            <svg xmlns="http://www.w3.org/2000/svg" width="21" height="21" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2" />
                                <circle cx="9" cy="7" r="4" />
                                <polyline points="16 11 18 13 22 9" />
                            </svg>
                        </div>
                        <span class="training-kpi-status">
                            <span class="training-status-dot"></span>
                            Active
                        </span>
                    </div>

                    <div class="training-kpi-number">
                        {{ $stats['active_enrollments'] }}
                    </div>

                    <div class="training-kpi-title">Active Enrollments</div>

                    <div class="training-kpi-description">
                        Ongoing trainee course assignments
                    </div>

                    <div class="training-kpi-bottom training-bottom-orange"></div>
                </div>
            </div>

            <!-- Completed Courses -->
            <div class="col-6 col-xl-3">
                <div class="admin-card training-kpi-card training-kpi-green h-100">
                    <div class="d-flex justify-content-between align-items-center">
                        <div class="training-kpi-icon training-icon-green">
                            <svg xmlns="http://www.w3.org/2000/svg" width="21" height="21" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M22 11.08V12a10 10 0 1 1-5.93-9.14" />
                                <polyline points="22 4 12 14.01 9 11.01" />
                            </svg>
                        </div>
                        <span class="training-kpi-label">COMPLETED</span>
                    </div>

                    <div class="training-kpi-number">
                        {{ $stats['completed_courses'] }}
                    </div>

                    <div class="training-kpi-title">Completed Courses</div>

                    <div class="training-kpi-description">
                        Courses finished by trainees
                    </div>

                    <div class="training-kpi-bottom training-bottom-green"></div>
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


<style>
    /* Training KPI Cards */
    .training-kpi-card {
        position: relative;
        overflow: hidden;
        padding: 22px 20px !important;
        min-height: 190px;
        border: 1px solid #E5EAF1 !important;
        border-radius: 15px !important;
        background: #FFFFFF;
        display: flex;
        flex-direction: column;
        transition: transform .25s ease, box-shadow .25s ease;
    }

    .training-kpi-card:hover {
        transform: translateY(-4px);
        box-shadow: 0 10px 28px rgba(15, 23, 42, .07);
    }

    .training-kpi-icon {
        width: 42px;
        height: 42px;
        flex-shrink: 0;
        border-radius: 12px;
        display: flex;
        align-items: center;
        justify-content: center;
    }

    .training-icon-blue {
        color: #3478D4;
        background: #EAF2FF;
    }

    .training-icon-purple {
        color: #8054C9;
        background: #F1EBFF;
    }

    .training-icon-orange {
        color: #D88836;
        background: #FFF2E5;
    }

    .training-icon-green {
        color: #249B64;
        background: #E7F8EF;
    }

    .training-kpi-label {
        font-size: 9px;
        font-weight: 700;
        letter-spacing: .8px;
        color: #94A3B8;
    }

    .training-kpi-number {
        margin-top: 17px;
        font-family: var(--font-serif-display);
        font-size: 2.35rem;
        font-weight: 500;
        line-height: 1.05;
        letter-spacing: -1px;
        color: #172033;
    }

    .training-kpi-title {
        margin-top: 7px;
        font-size: 13px;
        font-weight: 650;
        color: #263449;
    }

    .training-kpi-description {
        margin-top: 5px;
        font-size: 11.5px;
        line-height: 1.5;
        color: #8491A3;
    }

    .training-kpi-bottom {
        height: 3px;
        width: 42px;
        border-radius: 10px;
        margin-top: auto;
        padding-top: 0;
        position: absolute;
        bottom: 0;
        left: 20px;
    }

    .training-bottom-blue {
        background: #4788DC;
    }

    .training-bottom-purple {
        background: #926DD0;
    }

    .training-bottom-orange {
        background: #E5A052;
    }

    .training-bottom-green {
        background: #42B77B;
    }

    .training-kpi-status {
        display: inline-flex;
        align-items: center;
        gap: 5px;
        font-size: 10px;
        font-weight: 600;
        color: #249B64;
        background: #E7F8EF;
        padding: 5px 9px;
        border-radius: 20px;
    }

    .training-status-dot {
        height: 6px;
        width: 6px;
        border-radius: 50%;
        background: #249B64;
    }

    @media (min-width: 1200px) {
        .training-kpi-grid>div {
            min-width: 0;
        }
    }

    @media (max-width: 575.98px) {
        .training-kpi-card {
            padding: 16px 13px !important;
            min-height: 180px;
        }

        .training-kpi-number {
            font-size: 1.9rem;
        }

        .training-kpi-title {
            font-size: 12px;
        }

        .training-kpi-description {
            font-size: 10.5px;
        }

        .training-kpi-bottom {
            left: 13px;
        }

        .training-kpi-label {
            font-size: 8px;
        }
    }
</style>