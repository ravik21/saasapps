@if (isset($linkedQuizzes) && $linkedQuizzes->isNotEmpty())
    <div class="my-4 d-flex flex-column gap-3">
        @foreach ($linkedQuizzes as $linkedQuiz)
            @php
                $quizAttempts = isset($attemptsByQuiz) ? $attemptsByQuiz->get($linkedQuiz->id, collect()) : collect();
                $latestAttempt = $quizAttempts->first();
            @endphp
            <div class="p-4 rounded-3 border bg-white" style="border-color: #CBD5E1 !important;">
                <div class="d-flex flex-column flex-sm-row justify-content-between align-items-sm-start gap-3">
                    <div class="min-w-0">
                        <div class="d-flex flex-wrap align-items-center gap-2 mb-1.5">
                            <span class="badge-count-pill text-nowrap" style="font-size: 11px;">Lesson Quiz</span>
                            <span class="badge-count-pill text-nowrap" style="font-size: 11px;">{{ $linkedQuiz->questions_count }} Questions &middot; {{ $linkedQuiz->total_marks }} Marks</span>
                            <span class="badge-count-pill text-nowrap" style="font-size: 11px;">Attempts: {{ $quizAttempts->count() }} / {{ $linkedQuiz->max_attempts }}</span>
                            <span class="badge-count-pill text-nowrap" style="font-size: 11px;">{{ $linkedQuiz->time_limit_minutes > 0 ? $linkedQuiz->time_limit_minutes . ' mins' : 'Untimed' }}</span>
                        </div>

                        <h4 class="editorial-title mb-1" style="font-size: 1.15rem; color: #0F172A;">
                            {{ $linkedQuiz->title }}
                        </h4>

                        @if ($linkedQuiz->description)
                            <p class="mb-0 text-muted" style="font-size: 13.5px; line-height: 1.55;">
                                {{ $linkedQuiz->description }}
                            </p>
                        @endif
                    </div>

                    <div class="flex-shrink-0">
                        <a href="{{ route('training.my-courses.quizzes.show', [$course, $linkedQuiz]) }}" class="btn-primary-pill text-nowrap">
                            {{ $latestAttempt ? 'View / Take Quiz' : 'Take Quiz' }}
                        </a>
                    </div>
                </div>
            </div>
        @endforeach
    </div>
@endif
