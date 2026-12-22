<x-app-layout>
    <x-slot name="header">
        <h1 class="editorial-title mb-0" style="font-family: var(--font-serif-display); font-size: 1.85rem; font-weight: 400; color: #111827; letter-spacing: -0.025em; line-height: 1.2;">
            {{ __('Training Reports') }}
        </h1>
    </x-slot>

    <div class="py-3 w-100">
        <div class="d-flex justify-content-between align-items-center py-2 mb-4">
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb admin-breadcrumb mb-0">
                    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Home</a></li>
                    <li class="breadcrumb-item"><a href="{{ route('admin.training.index') }}">Training Management</a></li>
                    <li class="breadcrumb-item active" aria-current="page">Reports</li>
                </ol>
            </nav>
        </div>

        <!-- Filters -->
        <div class="admin-card p-4 mb-4">
            <form method="GET" action="{{ route('admin.training.reports') }}" class="row g-3 align-items-end">
                <div class="col-12 col-sm-6 col-lg-3 col-xl-2">
                    <label class="form-label fw-semibold small text-uppercase">Course</label>
                    <select name="course" class="form-select rounded-3">
                        <option value="">All Courses</option>
                        @foreach ($courses as $c)
                            <option value="{{ $c->id }}" @selected((string) $courseId === (string) $c->id)>{{ $c->title }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-12 col-sm-6 col-lg-3 col-xl-2">
                    <label class="form-label fw-semibold small text-uppercase">Trainee</label>
                    <select name="trainee" class="form-select rounded-3">
                        <option value="">All Trainees</option>
                        @foreach ($trainees as $t)
                            <option value="{{ $t->id }}" @selected((string) $traineeId === (string) $t->id)>{{ $t->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-12 col-sm-6 col-lg-3 col-xl-2">
                    <label class="form-label fw-semibold small text-uppercase">From</label>
                    <input type="date" name="date_from" value="{{ $dateFrom }}" class="form-control rounded-3">
                </div>
                <div class="col-12 col-sm-6 col-lg-3 col-xl-2">
                    <label class="form-label fw-semibold small text-uppercase">To</label>
                    <input type="date" name="date_to" value="{{ $dateTo }}" class="form-control rounded-3">
                </div>
                <div class="col-12 col-xl-4 d-flex gap-2">
                    <button type="submit" class="btn-primary-pill border-0 w-100 justify-content-center">Apply Filters</button>
                    <a href="{{ route('admin.training.reports') }}" class="btn-action-edit">Reset</a>
                </div>
            </form>
        </div>

        <!-- KPI Grid -->
        <div class="row g-3 mb-4">
            <div class="col-sm-6 col-xl-3">
                <div class="admin-card p-4 h-100">
                    <span class="text-muted small d-block mb-1">Total Assignments</span>
                    <div class="editorial-title fs-2 text-dark">{{ $totalAssignments }}</div>
                    <div class="small text-muted">Configured across courses</div>
                </div>
            </div>
            <div class="col-sm-6 col-xl-3">
                <div class="admin-card p-4 h-100">
                    <span class="text-muted small d-block mb-1">Total Submissions</span>
                    <div class="editorial-title fs-2 text-dark">{{ $totalSubmissions }}</div>
                    <div class="small text-muted">{{ $lateSubmissions }} late submissions</div>
                </div>
            </div>
            <div class="col-sm-6 col-xl-3">
                <div class="admin-card p-4 h-100">
                    <span class="text-muted small d-block mb-1">Pending Reviews</span>
                    <div class="editorial-title fs-2 text-dark">{{ $pendingReviews }}</div>
                    <div class="small text-muted">Awaiting instructor evaluation</div>
                </div>
            </div>
            <div class="col-sm-6 col-xl-3">
                <div class="admin-card p-4 h-100">
                    <span class="text-muted small d-block mb-1">Graded Submissions</span>
                    <div class="editorial-title fs-2 text-dark">{{ $gradedSubmissions }}</div>
                    <div class="small text-muted">Evaluated assignment attempts</div>
                </div>
            </div>
        </div>

        <!-- Quiz KPI Grid -->
        <div class="row g-3 mb-4">
            <div class="col-sm-6 col-xl-3">
                <div class="admin-card p-4 h-100">
                    <span class="text-muted small d-block mb-1">Total Quizzes</span>
                    <div class="editorial-title fs-2 text-dark">{{ $totalQuizzes }}</div>
                    <div class="small text-muted">Configured across courses</div>
                </div>
            </div>
            <div class="col-sm-6 col-xl-3">
                <div class="admin-card p-4 h-100">
                    <span class="text-muted small d-block mb-1">Quiz Attempts</span>
                    <div class="editorial-title fs-2 text-dark">{{ $totalQuizAttempts }}</div>
                    <div class="small text-muted">Total trainee quiz attempts</div>
                </div>
            </div>
            <div class="col-sm-6 col-xl-3">
                <div class="admin-card p-4 h-100">
                    <span class="text-muted small d-block mb-1">Passed Quiz Attempts</span>
                    <div class="editorial-title fs-2 text-dark">{{ $passedQuizAttempts }}</div>
                    <div class="small text-muted">Met or exceeded passing marks</div>
                </div>
            </div>
            <div class="col-sm-6 col-xl-3">
                <div class="admin-card p-4 h-100">
                    <span class="text-muted small d-block mb-1">Avg. Quiz Score</span>
                    <div class="editorial-title fs-2 text-dark">{{ $avgQuizScore }}%</div>
                    <div class="small text-muted">Across evaluated attempts</div>
                </div>
            </div>
        </div>

        <!-- Course-wise & Trainee-wise -->
        <div class="admin-card">
            <div class="admin-card-header">
                <h2 class="editorial-title mb-0" style="font-size: 1.25rem;">Course Assessment Overview</h2>
            </div>
            <div class="table-responsive">
                <table class="table admin-table align-middle mb-0">
                    <thead>
                        <tr>
                            <th>Course</th>
                            <th>Technology</th>
                            <th>Assignments</th>
                            <th>Quizzes</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($coursePerformance as $cp)
                            <tr>
                                <td class="fw-semibold">{{ $cp->title }}</td>
                                <td>{{ $cp->technology }}</td>
                                <td>{{ $cp->assignments_count }}</td>
                                <td>{{ $cp->quizzes_count }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="py-4 text-center text-muted">No courses available.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Trainee-wise Performance -->
        <div class="admin-card mt-4">
            <div class="admin-card-header">
                <h2 class="editorial-title mb-0" style="font-size: 1.25rem;">Trainee Performance</h2>
            </div>
            <div class="table-responsive">
                <table class="table admin-table align-middle mb-0">
                    <thead>
                        <tr>
                            <th>Trainee</th>
                            <th>Assignment Submissions</th>
                            <th>Graded Submissions</th>
                            <th>Quiz Attempts</th>
                            <th>Avg. Quiz Score</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($traineePerformance as $tp)
                            <tr>
                                <td class="fw-semibold">{{ $tp->name }}</td>
                                <td>{{ $tp->submissions_count }}</td>
                                <td>{{ $tp->graded_submissions_count }}</td>
                                <td>{{ $tp->quiz_attempts_count }}</td>
                                <td>{{ $tp->avg_quiz_percentage !== null ? $tp->avg_quiz_percentage . '%' : '—' }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="py-4 text-center text-muted">No trainees found.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if ($traineePerformance->hasPages())
                <div class="p-3 border-top">{{ $traineePerformance->links() }}</div>
            @endif
        </div>

        <!-- Recent Quiz Attempts -->
        <div class="admin-card mt-4">
            <div class="admin-card-header">
                <h2 class="editorial-title mb-0" style="font-size: 1.25rem;">Recent Quiz Attempts</h2>
            </div>
            <div class="table-responsive">
                <table class="table admin-table align-middle mb-0">
                    <thead>
                        <tr>
                            <th>Trainee</th>
                            <th>Quiz</th>
                            <th>Course</th>
                            <th>Score</th>
                            <th>Result</th>
                            <th class="text-end">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($recentQuizAttempts as $qa)
                            <tr>
                                <td class="fw-semibold">{{ $qa->user?->name }}</td>
                                <td>{{ $qa->quiz?->title }}</td>
                                <td>{{ $qa->quiz?->course?->title }}</td>
                                <td>{{ $qa->score }} / {{ $qa->total_marks }} ({{ number_format($qa->percentage, 1) }}%)</td>
                                <td>
                                    @if ($qa->is_passed === true)
                                        <span class="badge rounded-pill px-2 py-1" style="background-color: #ECFDF5; color: #047857; font-size: 11px;">Passed</span>
                                    @elseif ($qa->is_passed === false)
                                        <span class="badge rounded-pill px-2 py-1" style="background-color: #FEF2F2; color: #B91C1C; font-size: 11px;">Failed</span>
                                    @else
                                        <span class="text-muted small">{{ ucfirst(str_replace('_', ' ', $qa->status)) }}</span>
                                    @endif
                                </td>
                                <td class="text-end">
                                    <a href="{{ route('admin.training.quiz-attempts.show', $qa) }}" class="btn-action-edit" style="font-size: 12px !important;">View</a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="py-4 text-center text-muted">No quiz attempts recorded yet.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</x-app-layout>
