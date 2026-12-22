<x-trainee-layout>
    <x-slot name="header">
        <h1 class="editorial-title mb-0" style="font-family: var(--font-serif-display); font-size: 1.75rem; font-weight: 400; color: #111827; letter-spacing: -0.025em; line-height: 1.2;">
            {{ __('My Progress') }}
        </h1>
    </x-slot>

    <div class="py-3 w-100">
        <!-- Summary Metrics -->
        <div class="row g-3 mb-4">
            <div class="col-md-4">
                <div class="admin-card p-4 h-100">
                    <span class="text-muted fw-medium d-block mb-2" style="font-size: 13px; color: #64748B !important;">
                        Overall Learning Progress
                    </span>
                    <div class="editorial-title text-dark mb-2" style="font-family: var(--font-serif-display); font-size: 2.15rem; font-weight: 400; color: #0F172A !important;">
                        {{ $overallProgress }}%
                    </div>
                    <div class="progress" style="height: 7px; background-color: #E2E8F0; border-radius: 999px;">
                        <div class="progress-bar bg-dark" role="progressbar" style="width: {{ $overallProgress }}%; border-radius: 999px;" aria-valuenow="{{ $overallProgress }}" aria-valuemin="0" aria-valuemax="100"></div>
                    </div>
                </div>
            </div>

            <div class="col-md-4">
                <div class="admin-card p-4 h-100">
                    <span class="text-muted fw-medium d-block mb-2" style="font-size: 13px; color: #64748B !important;">
                        Completed Lessons
                    </span>
                    <div class="editorial-title text-dark mb-1" style="font-family: var(--font-serif-display); font-size: 2.15rem; font-weight: 400; color: #0F172A !important;">
                        {{ $completedLessons }}
                    </div>
                    <p class="text-muted mb-0" style="font-size: 12px; color: #64748B !important;">
                        Total published lessons completed
                    </p>
                </div>
            </div>

            <div class="col-md-4">
                <div class="admin-card p-4 h-100">
                    <span class="text-muted fw-medium d-block mb-2" style="font-size: 13px; color: #64748B !important;">
                        Pending Lessons
                    </span>
                    <div class="editorial-title text-dark mb-1" style="font-family: var(--font-serif-display); font-size: 2.15rem; font-weight: 400; color: #0F172A !important;">
                        {{ $pendingLessons }}
                    </div>
                    <p class="text-muted mb-0" style="font-size: 12px; color: #64748B !important;">
                        Remaining published lessons across assigned courses
                    </p>
                </div>
            </div>
        </div>

        <!-- Course-wise Progress -->
        <div class="admin-card">
            <div class="admin-card-header d-flex justify-content-between align-items-center">
                <div>
                    <h2 class="editorial-title mb-1" style="font-size: 1.35rem; letter-spacing: -0.02em;">
                        Course-wise Progress
                    </h2>
                    <p class="mb-0 text-muted" style="font-size: 13px; color: #64748B !important;">
                        Detailed breakdown of completed lessons, pending lessons, and completion status per course.
                    </p>
                </div>
                <span class="badge-count-pill">
                    {{ $courseProgress->count() }} {{ Str::plural('course', $courseProgress->count()) }}
                </span>
            </div>

            <div class="table-responsive">
                <table class="table admin-table align-middle mb-0">
                    <thead>
                        <tr>
                            <th scope="col">Course</th>
                            <th scope="col">Completed Lessons</th>
                            <th scope="col">Pending Lessons</th>
                            <th scope="col">Progress</th>
                            <th scope="col">Completion Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($courseProgress as $enrollment)
                            @php
                                $course = $enrollment->course;
                                $stats = $enrollment->progress_stats;
                            @endphp
                            <tr>
                                <td>
                                    <a href="{{ route('training.my-courses.show', $course) }}" class="fw-semibold text-decoration-none" style="color: #0F172A;">
                                        {{ $course->title }}
                                    </a>
                                    <div style="font-size: 12px; color: #64748B;">{{ $course->technology }}</div>
                                </td>
                                <td>{{ $stats['completed_lessons'] }}</td>
                                <td>{{ $stats['pending_lessons'] }}</td>
                                <td style="min-width: 160px;">
                                    <div class="d-flex justify-content-between small mb-1">
                                        <span>{{ $stats['percentage'] }}%</span>
                                    </div>
                                    <div class="progress" style="height: 6px; background-color: #E2E8F0; border-radius: 999px;">
                                        <div class="progress-bar bg-dark" style="width: {{ $stats['percentage'] }}%; border-radius: 999px;"></div>
                                    </div>
                                </td>
                                <td>
                                    <span class="badge-count-pill" style="font-size: 11.5px;">{{ $stats['status_label'] }}</span>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="py-5 text-center">
                                    <h3 class="editorial-title mb-1" style="font-size: 1.2rem; color: #0F172A;">No learning progress recorded yet</h3>
                                    <p class="text-muted mx-auto mb-0" style="font-size: 13px; max-width: 460px; color: #64748B !important;">
                                        Your course-by-course progress and lesson completion status will appear here once courses are assigned.
                                    </p>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Assignment Results -->
        <div class="admin-card mt-4">
            <div class="admin-card-header d-flex justify-content-between align-items-center">
                <h2 class="editorial-title mb-0" style="font-size: 1.25rem;">Assignment Submissions &amp; Feedback</h2>
                <span class="badge-count-pill">{{ $publishedAssignmentsCount ?? 0 }} assigned</span>
            </div>
            <div class="table-responsive">
                <table class="table admin-table align-middle mb-0">
                    <thead>
                        <tr>
                            <th>Assignment</th>
                            <th>Course</th>
                            <th>Attempt</th>
                            <th>Status</th>
                            <th>Marks</th>
                            <th>Feedback</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($assignmentSubmissions ?? [] as $sub)
                            <tr>
                                <td class="fw-semibold">{{ $sub->assignment?->title }}</td>
                                <td>{{ $sub->assignment?->course?->title }}</td>
                                <td>#{{ $sub->attempt_number }}</td>
                                <td><span class="badge-count-pill" style="font-size: 11px;">{{ $sub->statusLabel() }}</span></td>
                                <td>{{ $sub->marks_awarded !== null ? $sub->marks_awarded . ' / ' . $sub->assignment?->max_marks : '—' }}</td>
                                <td style="font-size: 12.5px; color: #475569;">{{ $sub->feedback ?: '—' }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="py-4 text-center text-muted">No assignment submissions yet.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Quiz Attempts & Scores -->
        <div class="admin-card mt-4">
            <div class="admin-card-header d-flex justify-content-between align-items-center">
                <h2 class="editorial-title mb-0" style="font-size: 1.25rem;">Quiz Attempts &amp; Scores</h2>
                <span class="badge-count-pill">{{ $publishedQuizzesCount ?? 0 }} available</span>
            </div>
            <div class="table-responsive">
                <table class="table admin-table align-middle mb-0">
                    <thead>
                        <tr>
                            <th>Quiz</th>
                            <th>Course</th>
                            <th>Attempt</th>
                            <th>Status</th>
                            <th>Score</th>
                            <th>Result</th>
                            <th class="text-end">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($quizAttempts ?? [] as $qa)
                            <tr>
                                <td class="fw-semibold">{{ $qa->quiz?->title }}</td>
                                <td>{{ $qa->quiz?->course?->title }}</td>
                                <td>#{{ $qa->attempt_number }}</td>
                                <td><span class="badge-count-pill" style="font-size: 11px;">{{ ucfirst(str_replace('_', ' ', $qa->status)) }}</span></td>
                                <td>
                                    @if ($qa->status === \App\Models\TrainingQuizAttempt::STATUS_IN_PROGRESS)
                                        —
                                    @else
                                        {{ $qa->score }} / {{ $qa->total_marks }} ({{ number_format($qa->percentage, 1) }}%)
                                    @endif
                                </td>
                                <td>
                                    @if ($qa->is_passed === true)
                                        <span class="badge rounded-pill px-2 py-1" style="background-color: #ECFDF5; color: #047857; font-size: 11px;">Passed</span>
                                    @elseif ($qa->is_passed === false)
                                        <span class="badge rounded-pill px-2 py-1" style="background-color: #FEF2F2; color: #B91C1C; font-size: 11px;">Failed</span>
                                    @else
                                        <span class="text-muted small">Pending</span>
                                    @endif
                                </td>
                                <td class="text-end">
                                    @if ($qa->quiz && $qa->quiz->course)
                                        @if ($qa->status === \App\Models\TrainingQuizAttempt::STATUS_IN_PROGRESS)
                                            <a href="{{ route('training.my-courses.quizzes.attempt', [$qa->quiz->course, $qa->quiz, $qa]) }}" class="btn-primary-pill" style="font-size: 12px !important;">Resume</a>
                                        @else
                                            <a href="{{ route('training.my-courses.quizzes.result', [$qa->quiz->course, $qa->quiz, $qa]) }}" class="btn-action-edit" style="font-size: 12px !important;">View Result</a>
                                        @endif
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="py-4 text-center text-muted">No quiz attempts recorded yet.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</x-trainee-layout>
