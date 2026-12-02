<x-trainee-layout>
    <x-slot name="header">
        <h1 class="editorial-title mb-0" style="font-family: var(--font-serif-display); font-size: 1.75rem; font-weight: 400; color: #111827; letter-spacing: -0.025em; line-height: 1.2;">
            {{ __('My Courses') }}
        </h1>
    </x-slot>

    <div class="py-3 w-100">
        <!-- Section Header & Filter Tabs -->
        <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-4">
            <div>
                <h2 class="editorial-title mb-1" style="font-size: 1.35rem; letter-spacing: -0.02em; color: #0F172A;">
                    Assigned Courses
                </h2>
                <p class="mb-0 text-muted" style="font-size: 13.5px; color: #64748B !important;">
                    Courses assigned specifically to {{ $user->name }}.
                </p>
            </div>

            <div class="d-flex flex-wrap gap-2">
                <a href="{{ route('training.my-courses', ['filter' => 'all']) }}"
                   class="{{ $filter === 'all' ? 'btn-primary-pill' : 'btn-action-edit' }}" style="font-size: 12.5px !important;">
                    All Courses
                </a>
                <a href="{{ route('training.my-courses', ['filter' => 'not_started']) }}"
                   class="{{ $filter === 'not_started' ? 'btn-primary-pill' : 'btn-action-edit' }} text-nowrap" style="font-size: 12.5px !important;">
                    Not Started
                </a>
                <a href="{{ route('training.my-courses', ['filter' => 'in_progress']) }}"
                   class="{{ $filter === 'in_progress' ? 'btn-primary-pill' : 'btn-action-edit' }}" style="font-size: 12.5px !important;">
                    In Progress
                </a>
                <a href="{{ route('training.my-courses', ['filter' => 'completed']) }}"
                   class="{{ $filter === 'completed' ? 'btn-primary-pill' : 'btn-action-edit' }}" style="font-size: 12.5px !important;">
                    Completed
                </a>
            </div>
        </div>

        @if ($enrollments->isEmpty())
            <div class="admin-card p-5 text-center">
                <h3 class="editorial-title mb-2" style="font-size: 1.3rem; color: #0F172A;">
                    {{ $filter === 'all' ? 'No courses assigned yet' : 'No matching courses' }}
                </h3>
                <p class="text-muted mx-auto mb-4" style="font-size: 13.5px; max-width: 480px; color: #64748B !important; line-height: 1.6;">
                    {{ $filter === 'all'
                        ? 'You do not have any courses assigned to your learning account yet. Once an administrator enrolls you in a course, it will appear here.'
                        : 'No assigned courses match the selected filter.' }}
                </p>
                <a href="{{ $filter === 'all' ? route('training.dashboard') : route('training.my-courses') }}" class="btn-primary-pill">
                    <span>{{ $filter === 'all' ? 'Back to Dashboard' : 'Show All Courses' }}</span>
                </a>
            </div>
        @else
            <div class="row g-4">
                @foreach ($enrollments as $enrollment)
                    @php
                        $course = $enrollment->course;
                        $stats = $enrollment->progress_stats;
                    @endphp
                    <div class="col-md-6 col-xl-4">
                        <div class="admin-card h-100 d-flex flex-column overflow-hidden">
                            <div class="bg-light position-relative" style="height: 168px;">
                                @if ($course->thumbnail_path)
                                    <img src="{{ asset('storage/' . $course->thumbnail_path) }}" alt="{{ $course->title }}" class="w-100 h-100 object-fit-cover">
                                @else
                                    <div class="w-100 h-100 d-flex align-items-center justify-content-center" style="background-color: #18181B; color: #FFFFFF; font-family: var(--font-serif-display); font-size: 2rem;">
                                        {{ $course->technology }}
                                    </div>
                                @endif
                            </div>

                            <div class="p-4 flex-grow-1 d-flex flex-column">
                                <div class="d-flex flex-wrap gap-1.5 mb-2">
                                    <span class="badge-count-pill" style="font-size: 11px;">{{ $course->technology }}</span>
                                    <span class="badge-count-pill" style="font-size: 11px;">{{ $course->difficulty }}</span>
                                    <span class="badge-count-pill" style="font-size: 11px;">{{ $course->formattedDuration() }}</span>
                                    <span class="badge rounded-pill px-2 py-0.5 text-nowrap" style="background-color: #F1F5F9; color: #0F172A; font-size: 11px;">
                                        {{ $stats['status_label'] }}
                                    </span>
                                </div>

                                <h3 class="editorial-title mb-2" style="font-size: 1.2rem; color: #0F172A;">
                                    <a href="{{ route('training.my-courses.show', $course) }}" class="text-decoration-none text-dark">
                                        {{ $course->title }}
                                    </a>
                                </h3>

                                <p class="text-muted mb-3" style="font-size: 12.5px; color: #64748B !important;">
                                    {{ $course->published_modules_count ?? 0 }} {{ Str::plural('Module', $course->published_modules_count ?? 0) }} &middot;
                                    {{ $stats['total_lessons'] }} {{ Str::plural('Lesson', $stats['total_lessons']) }}
                                </p>

                                <div class="mt-auto pt-2">
                                    <div class="d-flex justify-content-between small mb-1" style="color: #64748B;">
                                        <span>{{ $stats['completed_lessons'] }}/{{ $stats['total_lessons'] }} lessons completed</span>
                                        <span class="fw-semibold text-dark">{{ $stats['percentage'] }}%</span>
                                    </div>
                                    <div class="progress mb-3" style="height: 6px; background-color: #E2E8F0; border-radius: 999px;">
                                        <div class="progress-bar bg-dark" role="progressbar" style="width: {{ $stats['percentage'] }}%; border-radius: 999px;"></div>
                                    </div>

                                    <div class="d-flex justify-content-between text-muted mb-3" style="font-size: 11.5px;">
                                        <span>Enrolled {{ $enrollment->assigned_at?->format('M d, Y') }}</span>
                                        @if ($enrollment->target_completion_date)
                                            <span>Target {{ $enrollment->target_completion_date->format('M d, Y') }}</span>
                                        @endif
                                    </div>

                                    <a href="{{ route('training.my-courses.continue', $course) }}" class="btn-primary-pill w-100 justify-content-center">
                                        {{ $stats['status_label'] === 'Completed' ? 'Review Course' : 'Continue Learning' }}
                                    </a>
                                </div>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
        @endif
    </div>
</x-trainee-layout>
