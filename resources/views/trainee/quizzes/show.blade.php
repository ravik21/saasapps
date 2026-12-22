<x-trainee-layout>
    <x-slot name="header">
        <h1 class="editorial-title mb-0" style="font-family: var(--font-serif-display); font-size: 1.65rem; font-weight: 400; color: #111827;">
            {{ $quiz->title }}
        </h1>
    </x-slot>

    <div class="py-3 w-100">
        @if (session('error'))
            <div class="mb-4 p-3 rounded-3" style="background-color: #FEF2F2; border: 1px solid #FECACA; color: #991B1B; font-size: 13.5px;">
                {{ session('error') }}
            </div>
        @endif

        <nav aria-label="breadcrumb" class="mb-4">
            <ol class="breadcrumb admin-breadcrumb mb-0">
                <li class="breadcrumb-item"><a href="{{ route('training.my-courses') }}">My Courses</a></li>
                <li class="breadcrumb-item"><a href="{{ route('training.my-courses.show', $course) }}">{{ $course->title }}</a></li>
                <li class="breadcrumb-item active">{{ $quiz->title }}</li>
            </ol>
        </nav>

        <div class="admin-card p-4 p-lg-5 mb-4">
            <div class="d-flex flex-wrap gap-2 mb-3">
                <span class="badge-count-pill">{{ $quiz->questions_count }} {{ Str::plural('Question', $quiz->questions_count) }}</span>
                <span class="badge-count-pill">Total Marks: {{ $quiz->total_marks }}</span>
                <span class="badge-count-pill">Passing Marks: {{ $quiz->passing_marks }}</span>
                <span class="badge-count-pill">{{ $quiz->time_limit_minutes > 0 ? $quiz->time_limit_minutes . ' Minutes' : 'Untimed' }}</span>
                <span class="badge-count-pill">Attempts: {{ $attemptsUsed }} / {{ $quiz->max_attempts }}</span>
            </div>

            <h2 class="editorial-title mb-2" style="font-size: 1.75rem; color: #0F172A;">{{ $quiz->title }}</h2>
            @if ($quiz->description)
                <p class="text-muted mb-4" style="font-size: 14.5px; line-height: 1.65;">{{ $quiz->description }}</p>
            @endif

            <div class="d-flex flex-wrap gap-2">
                @if ($activeAttempt)
                    <a href="{{ route('training.my-courses.quizzes.attempt', [$course, $quiz, $activeAttempt]) }}" class="btn-primary-pill">
                        Resume In-Progress Attempt &rarr;
                    </a>
                @elseif ($canStart)
                    <form method="POST" action="{{ route('training.my-courses.quizzes.start', [$course, $quiz]) }}" class="m-0">
                        @csrf
                        <button type="submit" class="btn-primary-pill border-0">
                            Start Quiz Attempt &rarr;
                        </button>
                    </form>
                @elseif ($quiz->questions_count === 0)
                    <span class="text-muted small">This quiz does not have any questions yet.</span>
                @else
                    <span class="badge rounded-pill px-3 py-2" style="background-color: #F8FAFC; border: 1px solid #E2E8F0; color: #475569;">
                        Maximum attempts reached ({{ $attemptsUsed }} / {{ $quiz->max_attempts }})
                    </span>
                @endif

                <a href="{{ route('training.my-courses.show', $course) }}" class="btn-action-edit">
                    &larr; Back to Course
                </a>
            </div>
        </div>

        @if ($attempts->isNotEmpty())
            <div class="admin-card">
                <div class="admin-card-header">
                    <h3 class="editorial-title mb-0" style="font-size: 1.25rem;">Your Attempts</h3>
                </div>
                <div class="table-responsive">
                    <table class="table admin-table align-middle mb-0">
                        <thead>
                            <tr>
                                <th>Attempt</th>
                                <th>Status</th>
                                <th>Score</th>
                                <th>Result</th>
                                <th>Submitted</th>
                                <th class="text-end">Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($attempts as $att)
                                <tr>
                                    <td class="fw-semibold">#{{ $att->attempt_number }}</td>
                                    <td><span class="badge-count-pill" style="font-size: 11px;">{{ ucfirst(str_replace('_', ' ', $att->status)) }}</span></td>
                                    <td>
                                        @if ($att->status === \App\Models\TrainingQuizAttempt::STATUS_IN_PROGRESS)
                                            —
                                        @else
                                            {{ $att->score }} / {{ $att->total_marks }} ({{ number_format($att->percentage, 1) }}%)
                                        @endif
                                    </td>
                                    <td>
                                        @if ($att->is_passed === true)
                                            <span class="badge rounded-pill px-2 py-1" style="background-color: #ECFDF5; color: #047857; font-size: 11px;">Passed</span>
                                        @elseif ($att->is_passed === false)
                                            <span class="badge rounded-pill px-2 py-1" style="background-color: #FEF2F2; color: #B91C1C; font-size: 11px;">Failed</span>
                                        @else
                                            <span class="text-muted small">—</span>
                                        @endif
                                    </td>
                                    <td class="small text-muted">{{ $att->submitted_at?->format('M d, Y H:i') ?: 'In Progress' }}</td>
                                    <td class="text-end">
                                        @if ($att->status === \App\Models\TrainingQuizAttempt::STATUS_IN_PROGRESS)
                                            <a href="{{ route('training.my-courses.quizzes.attempt', [$course, $quiz, $att]) }}" class="btn-primary-pill" style="font-size: 12px !important;">Resume</a>
                                        @else
                                            <a href="{{ route('training.my-courses.quizzes.result', [$course, $quiz, $att]) }}" class="btn-action-edit" style="font-size: 12px !important;">View Result</a>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        @endif
    </div>
</x-trainee-layout>
