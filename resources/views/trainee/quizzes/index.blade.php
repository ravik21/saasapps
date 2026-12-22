<x-trainee-layout>
    <x-slot name="header">
        <h1 class="editorial-title mb-0" style="font-family: var(--font-serif-display); font-size: 1.75rem; font-weight: 400; color: #111827;">
            {{ __('Quizzes') }}
        </h1>
    </x-slot>

    <div class="py-3 w-100">
        <div class="admin-card">
            <div class="admin-card-header d-flex justify-content-between align-items-center">
                <div>
                    <h2 class="editorial-title mb-1" style="font-size: 1.35rem;">Available Course Quizzes</h2>
                    <p class="mb-0 text-muted small">Assessments across your enrolled training courses.</p>
                </div>
                <span class="badge-count-pill">{{ $quizzes->count() }} {{ Str::plural('quiz', $quizzes->count()) }}</span>
            </div>

            <div class="table-responsive">
                <table class="table admin-table align-middle mb-0">
                    <thead>
                        <tr>
                            <th>Quiz</th>
                            <th>Course / Scope</th>
                            <th>Questions &amp; Marks</th>
                            <th>Attempts</th>
                            <th>Best Score</th>
                            <th class="text-end">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($quizzes as $quiz)
                            @php
                                $quizAttempts = $attemptsByQuiz->get($quiz->id, collect());
                                $evaluatedAttempts = $quizAttempts->where('status', \App\Models\TrainingQuizAttempt::STATUS_EVALUATED);
                                $bestAttempt = $evaluatedAttempts->sortByDesc('score')->first();
                                $inProgress = $quizAttempts->firstWhere('status', \App\Models\TrainingQuizAttempt::STATUS_IN_PROGRESS);
                            @endphp
                            <tr>
                                <td>
                                    <a href="{{ route('training.my-courses.quizzes.show', [$quiz->course, $quiz]) }}" class="fw-semibold text-decoration-none" style="color: #0F172A;">
                                        {{ $quiz->title }}
                                    </a>
                                    <div class="small text-muted">
                                        {{ $quiz->time_limit_minutes > 0 ? $quiz->time_limit_minutes . ' mins' : 'Untimed' }}
                                    </div>
                                </td>
                                <td>
                                    <div class="fw-medium">{{ $quiz->course?->title }}</div>
                                    <div class="small text-muted">
                                        @if ($quiz->lesson)
                                            {{ $quiz->module?->title }} &rsaquo; {{ $quiz->lesson->title }}
                                        @elseif ($quiz->module)
                                            {{ $quiz->module->title }}
                                        @else
                                            Course-level
                                        @endif
                                    </div>
                                </td>
                                <td class="small">
                                    {{ $quiz->questions_count }} questions &middot; {{ $quiz->total_marks }} marks (Pass: {{ $quiz->passing_marks }})
                                </td>
                                <td>{{ $quizAttempts->count() }} / {{ $quiz->max_attempts }}</td>
                                <td>
                                    @if ($bestAttempt)
                                        <span class="fw-semibold">{{ $bestAttempt->score }} / {{ $bestAttempt->total_marks }}</span>
                                        <span class="small text-muted">({{ number_format($bestAttempt->percentage, 1) }}%)</span>
                                        @if ($bestAttempt->is_passed)
                                            <span class="badge rounded-pill ms-1" style="background-color: #ECFDF5; color: #047857; font-size: 10.5px;">Passed</span>
                                        @else
                                            <span class="badge rounded-pill ms-1" style="background-color: #FEF2F2; color: #B91C1C; font-size: 10.5px;">Failed</span>
                                        @endif
                                    @else
                                        <span class="text-muted small">Not attempted</span>
                                    @endif
                                </td>
                                <td class="text-end">
                                    @if ($inProgress)
                                        <a href="{{ route('training.my-courses.quizzes.attempt', [$quiz->course, $quiz, $inProgress]) }}" class="btn-primary-pill" style="font-size: 12px !important;">
                                            Resume Quiz
                                        </a>
                                    @else
                                        <a href="{{ route('training.my-courses.quizzes.show', [$quiz->course, $quiz]) }}" class="btn-action-edit" style="font-size: 12px !important;">
                                            Open Quiz
                                        </a>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="py-5 text-center text-muted">
                                    No published quizzes available for your enrolled courses yet.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</x-trainee-layout>
