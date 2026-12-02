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
                <div class="col-md-2">
                    <label class="form-label fw-semibold small text-uppercase">Course</label>
                    <select name="course" class="form-select rounded-3">
                        <option value="">All Courses</option>
                        @foreach ($courses as $c)
                            <option value="{{ $c->id }}" @selected((string) $courseId === (string) $c->id)>{{ $c->title }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-2">
                    <label class="form-label fw-semibold small text-uppercase">Trainee</label>
                    <select name="trainee" class="form-select rounded-3">
                        <option value="">All Trainees</option>
                        @foreach ($trainees as $t)
                            <option value="{{ $t->id }}" @selected((string) $traineeId === (string) $t->id)>{{ $t->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-2">
                    <label class="form-label fw-semibold small text-uppercase">From</label>
                    <input type="date" name="date_from" value="{{ $dateFrom }}" class="form-control rounded-3">
                </div>
                <div class="col-md-2">
                    <label class="form-label fw-semibold small text-uppercase">To</label>
                    <input type="date" name="date_to" value="{{ $dateTo }}" class="form-control rounded-3">
                </div>
                <div class="col-md-4 d-flex gap-2">
                    <button type="submit" class="btn-primary-pill border-0 w-100 justify-content-center">Apply Filters</button>
                    <a href="{{ route('admin.training.reports') }}" class="btn-action-edit">Reset</a>
                </div>
            </form>
        </div>

        <!-- KPI Grid -->
        <div class="row g-3 mb-4">
            <div class="col-sm-6 col-xl-3">
                <div class="admin-card p-4 h-100">
                    <span class="text-muted small d-block mb-1">Assignments &amp; Submissions</span>
                    <div class="editorial-title fs-2 text-dark">{{ $totalSubmissions }}</div>
                    <div class="small text-muted">{{ $totalAssignments }} assignments &middot; {{ $pendingReviews }} pending &middot; {{ $lateSubmissions }} late</div>
                </div>
            </div>
            <div class="col-sm-6 col-xl-3">
                <div class="admin-card p-4 h-100">
                    <span class="text-muted small d-block mb-1">Graded Submissions</span>
                    <div class="editorial-title fs-2 text-dark">{{ $gradedSubmissions }}</div>
                    <div class="small text-muted">Evaluated assignment attempts</div>
                </div>
            </div>
            <div class="col-sm-6 col-xl-3">
                <div class="admin-card p-4 h-100">
                    <span class="text-muted small d-block mb-1">Quiz Attempts</span>
                    <div class="editorial-title fs-2 text-dark">{{ $quizAttemptsCount }}</div>
                    <div class="small text-muted">{{ $totalQuizzes }} quizzes configured</div>
                </div>
            </div>
            <div class="col-sm-6 col-xl-3">
                <div class="admin-card p-4 h-100">
                    <span class="text-muted small d-block mb-1">Average Quiz Score / Pass Rate</span>
                    <div class="editorial-title fs-2 text-dark">{{ $averageQuizScore !== null ? $averageQuizScore . '%' : '—' }}</div>
                    <div class="small text-muted">Pass rate: {{ $passRate !== null ? $passRate . '%' : 'Insufficient data' }}</div>
                </div>
            </div>
        </div>

        <!-- Weak Topic Identification -->
        <div class="admin-card mb-4">
            <div class="admin-card-header">
                <h2 class="editorial-title mb-1" style="font-size: 1.25rem;">Weak Topic Identification</h2>
                <p class="mb-0 text-muted" style="font-size: 12.5px;">Topics with at least 3 evaluated quiz responses, ordered by lowest accuracy.</p>
            </div>
            <div class="table-responsive">
                <table class="table admin-table align-middle mb-0">
                    <thead>
                        <tr>
                            <th>Topic</th>
                            <th>Evaluated Responses</th>
                            <th>Correct</th>
                            <th>Incorrect</th>
                            <th>Avg Marks</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($weakTopics as $topicRow)
                            <tr>
                                <td class="fw-semibold">{{ $topicRow->topic }}</td>
                                <td>{{ $topicRow->total_responses }}</td>
                                <td class="text-success">{{ $topicRow->correct_responses }}</td>
                                <td class="text-danger">{{ $topicRow->incorrect_responses }}</td>
                                <td>{{ round((float) $topicRow->avg_marks, 2) }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="py-4 text-center text-muted">
                                    Insufficient evaluated topic data (requires at least 3 evaluated responses per topic).
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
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
                            <th>Evaluated Quizzes</th>
                            <th>Average Quiz Score</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($traineePerformance as $tp)
                            <tr>
                                <td class="fw-semibold">{{ $tp->name }}</td>
                                <td>{{ $tp->submissions_count }}</td>
                                <td>{{ $tp->evaluated_quizzes_count }}</td>
                                <td>{{ $tp->avg_quiz_pct !== null ? $tp->avg_quiz_pct . '%' : '—' }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="py-4 text-center text-muted">No trainees found.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if ($traineePerformance->hasPages())
                <div class="p-3 border-top">{{ $traineePerformance->links() }}</div>
            @endif
        </div>
    </div>
</x-app-layout>
