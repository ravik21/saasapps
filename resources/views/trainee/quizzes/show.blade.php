<x-trainee-layout>
    <x-slot name="header">
        <h1 class="editorial-title mb-0" style="font-family: var(--font-serif-display); font-size: 1.65rem; font-weight: 400; color: #111827;">
            {{ $quiz->title }}
        </h1>
    </x-slot>

    <div class="py-3 w-100">
        @if (session('error'))
            <div class="mb-4 p-3 rounded-3" style="background-color: #FEF2F2; border: 1px solid #FECACA; color: #991B1B;">
                {{ session('error') }}
            </div>
        @endif

        <nav aria-label="breadcrumb" class="mb-4">
            <ol class="breadcrumb admin-breadcrumb mb-0">
                <li class="breadcrumb-item"><a href="{{ route('training.quizzes.index') }}">Quizzes</a></li>
                <li class="breadcrumb-item"><a href="{{ route('training.my-courses.show', $course) }}">{{ $course->title }}</a></li>
                <li class="breadcrumb-item active">{{ $quiz->lesson->title }}</li>
            </ol>
        </nav>

        <div class="admin-card p-4 p-lg-5 mb-4">
            <div class="d-flex flex-wrap gap-2 mb-3">
                <span class="badge-count-pill">{{ $quiz->questions_count }} {{ Str::plural('question', $quiz->questions_count) }}</span>
                <span class="badge-count-pill">{{ $quiz->total_marks }} {{ Str::plural('mark', $quiz->total_marks) }}</span>
                <span class="badge-count-pill">Pass: {{ $quiz->passing_marks }} marks</span>
                @if ($quiz->time_limit_minutes > 0)
                    <span class="badge-count-pill">{{ $quiz->time_limit_minutes }} {{ Str::plural('minute', $quiz->time_limit_minutes) }} limit</span>
                @endif
                <span class="badge-count-pill">
                    @if ($quiz->max_attempts > 0)
                        {{ $quiz->max_attempts }} {{ Str::plural('attempt', $quiz->max_attempts) }} max ({{ max(0, $quiz->max_attempts - $attempts->count()) }} left)
                    @else
                        Unlimited attempts
                    @endif
                </span>
            </div>

            <p class="small text-uppercase fw-semibold text-muted mb-2">{{ $quiz->lesson->module->title }}</p>
            <h2 class="editorial-title mb-2" style="font-size: 1.75rem; color: #0F172A;">{{ $quiz->title }}</h2>
            <p class="text-muted mb-4" style="font-size: 14.5px; line-height: 1.65;">
                {{ $quiz->description ?: 'Check your understanding of this chapter.' }}
            </p>

            <div class="d-flex flex-wrap gap-2 align-items-center">
                @if ($activeAttempt)
                    <a href="{{ route('training.my-courses.quizzes.attempt', [$course, $quiz, $activeAttempt]) }}" class="btn-primary-pill">
                        Continue Quiz &rarr;
                    </a>
                @elseif ($canStartNewAttempt)
                    <form method="POST" action="{{ route('training.my-courses.quizzes.start', [$course, $quiz]) }}" class="m-0">
                        @csrf
                        <button type="submit" class="btn-primary-pill border-0">
                            {{ $attempts->isNotEmpty() ? 'Retry Quiz' : 'Start Quiz' }} &rarr;
                        </button>
                    </form>
                @else
                    <span class="badge rounded-pill px-3 py-2" style="background-color: #FEF2F2; color: #991B1B; border: 1px solid #FECACA; font-size: 12.5px;">
                        Maximum attempts reached
                    </span>
                @endif
                <a href="{{ route('training.my-courses.lesson', [$course, $quiz->lesson]) }}" class="btn-action-edit">
                    Back to Chapter
                </a>
            </div>
        </div>

        @if ($attempts->isNotEmpty())
            <div class="admin-card">
                <div class="admin-card-header">
                    <h3 class="editorial-title mb-0" style="font-size: 1.25rem;">Attempt History</h3>
                </div>
                <div class="table-responsive">
                    <table class="table admin-table align-middle mb-0">
                        <thead>
                            <tr>
                                <th>Attempt</th>
                                <th>Score</th>
                                <th>Result</th>
                                <th>Submitted</th>
                                <th class="text-end">Review</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($attempts as $attempt)
                                <tr>
                                    <td class="fw-semibold">#{{ $attempt->attempt_number }}</td>
                                    <td>
                                        @if ($attempt->status === \App\Models\TrainingQuizAttempt::STATUS_IN_PROGRESS)
                                            In progress
                                        @elseif (! $quiz->show_results_after_submission)
                                            Hidden
                                        @else
                                            {{ $attempt->score }} / {{ $attempt->total_marks }} ({{ number_format($attempt->percentage, 1) }}%)
                                        @endif
                                    </td>
                                    <td>
                                        @if ($attempt->status === \App\Models\TrainingQuizAttempt::STATUS_IN_PROGRESS)
                                            —
                                        @elseif (! $quiz->show_results_after_submission)
                                            <span class="text-muted">Hidden</span>
                                        @elseif ($attempt->status === \App\Models\TrainingQuizAttempt::STATUS_EXPIRED)
                                            <span class="text-danger fw-semibold">Expired</span>
                                        @elseif ($attempt->is_passed === true)
                                            <span class="text-success fw-semibold">Passed</span>
                                        @elseif ($attempt->is_passed === false)
                                            <span class="text-danger fw-semibold">Not passed</span>
                                        @else
                                            —
                                        @endif
                                    </td>
                                    <td>{{ $attempt->submitted_at?->format('M d, Y H:i') ?: '—' }}</td>
                                    <td class="text-end">
                                        @if ($attempt->status === \App\Models\TrainingQuizAttempt::STATUS_IN_PROGRESS)
                                            <a href="{{ route('training.my-courses.quizzes.attempt', [$course, $quiz, $attempt]) }}" class="btn-action-edit">Continue</a>
                                        @else
                                            <a href="{{ route('training.my-courses.quizzes.result', [$course, $quiz, $attempt]) }}" class="btn-action-edit">Review</a>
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
