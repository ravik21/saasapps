<x-trainee-layout>
    <x-slot name="header">
        <h1 class="editorial-title mb-0" style="font-family: var(--font-serif-display); font-size: 1.65rem; font-weight: 400; color: #111827;">
            Quiz Results: {{ $quiz->title }}
        </h1>
    </x-slot>

    <div class="py-3 w-100">
        @if (session('success'))
            <div class="mb-4 p-3 rounded-3" style="background-color: #ECFDF5; border: 1px solid #A7F3D0; color: #065F46;">
                {{ session('success') }}
            </div>
        @endif

        @if (session('error'))
            <div class="mb-4 p-3 rounded-3" style="background-color: #FEF2F2; border: 1px solid #FECACA; color: #991B1B;">
                {{ session('error') }}
            </div>
        @endif

        <nav aria-label="breadcrumb" class="mb-4">
            <ol class="breadcrumb admin-breadcrumb mb-0">
                <li class="breadcrumb-item"><a href="{{ route('training.quizzes.index') }}">Quizzes</a></li>
                <li class="breadcrumb-item"><a href="{{ route('training.my-courses.show', $course) }}">{{ $course->title }}</a></li>
                <li class="breadcrumb-item active">{{ $quiz->lesson->title }} results</li>
            </ol>
        </nav>

        <div class="admin-card p-4 p-lg-5 mb-4">
            <div class="row align-items-center g-4">
                <div class="{{ $quiz->show_results_after_submission ? 'col-md-7' : 'col-12' }}">
                    @if ($quiz->show_results_after_submission)
                        @if ($attempt->status === \App\Models\TrainingQuizAttempt::STATUS_EXPIRED)
                            <span class="badge rounded-pill px-3 py-1 mb-2 bg-danger-subtle text-danger">
                                Expired
                            </span>
                        @else
                            <span class="badge rounded-pill px-3 py-1 mb-2 {{ $attempt->is_passed ? 'bg-success-subtle text-success' : 'bg-danger-subtle text-danger' }}">
                                {{ $attempt->is_passed ? 'Passed' : 'Not Passed' }}
                            </span>
                        @endif
                    @else
                        <span class="badge rounded-pill px-3 py-1 mb-2 bg-secondary-subtle text-secondary">
                            Submitted
                        </span>
                    @endif
                    <h2 class="editorial-title mb-2" style="font-size: 1.65rem;">{{ $quiz->lesson->title }}</h2>
                    <p class="text-muted mb-3">Attempt #{{ $attempt->attempt_number }} &middot; Submitted {{ $attempt->submitted_at?->format('M d, Y H:i') }}</p>
                    @unless ($quiz->show_results_after_submission)
                        <p class="text-muted mb-3">Results are hidden for this quiz.</p>
                    @endunless
                    <div class="d-flex flex-wrap gap-2 align-items-center">
                        @if ($canRetry)
                            <form method="POST" action="{{ route('training.my-courses.quizzes.start', [$course, $quiz]) }}" class="m-0">
                                @csrf
                                <button type="submit" class="btn-primary-pill border-0">Retry Quiz &rarr;</button>
                            </form>
                        @endif
                        <a href="{{ route('training.my-courses.quizzes.show', [$course, $quiz]) }}" class="btn-action-edit">Attempt History</a>
                        <a href="{{ route('training.my-courses.lesson', [$course, $quiz->lesson]) }}" class="btn-action-edit">Back to Chapter</a>
                    </div>
                </div>
                @if ($quiz->show_results_after_submission)
                    <div class="col-md-5">
                        <div class="p-4 rounded-3 border text-center" style="background-color: #FAFBFC; border-color: #E2E8F0 !important;">
                            <div class="small text-uppercase fw-semibold text-muted mb-1">Total Score</div>
                            <div class="editorial-title text-dark mb-1" style="font-size: 2.5rem; line-height: 1.1;">
                                {{ $attempt->score }} <span class="fs-5 text-muted">/ {{ $attempt->total_marks }}</span>
                            </div>
                            <div class="fw-semibold text-muted">{{ number_format($attempt->percentage, 1) }}%</div>
                            <div class="small mt-3">
                                <span class="text-success">{{ $correctAnswers }} correct</span>
                                <span class="mx-1 text-muted">&middot;</span>
                                <span class="text-danger">{{ $incorrectAnswers }} incorrect</span>
                            </div>
                        </div>
                    </div>
                @endif
            </div>
        </div>

        @if ($quiz->show_results_after_submission)
            <h2 class="editorial-title mb-3" style="font-size: 1.35rem;">Review Answers</h2>
            @foreach ($questions as $index => $question)
                @php
                    $answer = $answersByQuestion->get($question->id);
                    $selectedIds = collect($answer?->selected_option_ids ?? [])->map(fn ($id) => (int) $id);
                @endphp
                <section class="admin-card p-4 mb-3">
                    <div class="d-flex justify-content-between align-items-center gap-2 mb-2">
                        <span class="fw-semibold small text-uppercase text-muted">Question {{ $index + 1 }}</span>
                        <span class="badge-count-pill">{{ $answer?->marks_awarded ?? 0 }} / {{ $question->marks }} marks</span>
                    </div>
                    <p class="fw-medium mb-3" style="white-space: pre-line;">{{ $question->question_text }}</p>
                    <div class="d-flex flex-column gap-2">
                        @foreach ($question->options as $option)
                            @php
                                $isSelected = $selectedIds->contains((int) $option->id);
                                $isCorrect = $option->is_correct;
                                $revealCorrect = $quiz->show_correct_answers && $isCorrect;
                                $optionStyle = $revealCorrect
                                    ? 'background-color: #ECFDF5; border-color: #A7F3D0 !important;'
                                    : ($isSelected
                                        ? ($quiz->show_correct_answers
                                            ? 'background-color: #FEF2F2; border-color: #FECACA !important;'
                                            : 'background-color: #F8FAFC; border-color: #CBD5E1 !important;')
                                        : 'background-color: #FFFFFF;');
                            @endphp
                            <div class="p-3 rounded-3 border d-flex flex-wrap justify-content-between align-items-center gap-2"
                                 style="{{ $optionStyle }}">
                                <span>{{ $option->option_text }}</span>
                                <span class="small fw-semibold">
                                    @if ($isSelected)
                                        <span class="{{ $quiz->show_correct_answers ? ($isCorrect ? 'text-success' : 'text-danger') : 'text-secondary' }}">Your answer</span>
                                    @endif
                                    @if ($revealCorrect)
                                        <span class="text-success">@if ($isSelected)&middot; @endif Correct answer</span>
                                    @endif
                                </span>
                            </div>
                        @endforeach
                        @if ($selectedIds->isEmpty())
                            <p class="small text-danger mb-0">No answer selected.</p>
                        @endif
                    </div>
                    @if ($quiz->show_correct_answers && $question->explanation)
                        <div class="mt-3 p-3 rounded-3" style="background-color: #F8FAFC;">
                            <div class="small fw-semibold mb-1">Explanation</div>
                            <p class="small text-muted mb-0">{{ $question->explanation }}</p>
                        </div>
                    @endif
                </section>
            @endforeach
        @endif

        @if ($attemptHistory->isNotEmpty())
            <div class="admin-card mt-4">
                <div class="admin-card-header">
                    <h2 class="editorial-title mb-0" style="font-size: 1.25rem;">Previous Attempts</h2>
                </div>
                <div class="table-responsive">
                    <table class="table admin-table align-middle mb-0">
                        <thead>
                            <tr><th>Attempt</th><th>Score</th><th>Status</th><th>Submitted</th><th class="text-end">Review</th></tr>
                        </thead>
                        <tbody>
                            @foreach ($attemptHistory as $previousAttempt)
                                <tr>
                                    <td>#{{ $previousAttempt->attempt_number }}</td>
                                    <td>
                                        @if ($quiz->show_results_after_submission)
                                            {{ $previousAttempt->score }} / {{ $previousAttempt->total_marks }} ({{ number_format($previousAttempt->percentage, 1) }}%)
                                        @else
                                            Hidden
                                        @endif
                                    </td>
                                    <td>
                                        @if (! $quiz->show_results_after_submission)
                                            Hidden
                                        @elseif ($previousAttempt->status === \App\Models\TrainingQuizAttempt::STATUS_EXPIRED)
                                            Expired
                                        @else
                                            {{ $previousAttempt->is_passed ? 'Passed' : 'Not passed' }}
                                        @endif
                                    </td>
                                    <td>{{ $previousAttempt->submitted_at?->format('M d, Y H:i') }}</td>
                                    <td class="text-end">
                                        <a href="{{ route('training.my-courses.quizzes.result', [$course, $quiz, $previousAttempt]) }}" class="btn-action-edit">Review</a>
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
