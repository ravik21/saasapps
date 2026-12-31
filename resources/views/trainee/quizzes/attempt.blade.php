<x-trainee-layout>
    <x-slot name="header">
        <h1 class="editorial-title mb-0" style="font-family: var(--font-serif-display); font-size: 1.65rem; font-weight: 400; color: #111827;">
            {{ $quiz->title }}
        </h1>
    </x-slot>

    <div class="py-3 w-100">
        <div class="admin-card p-3 p-md-4 mb-4">
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-3">
                <div>
                    <div class="fw-semibold" style="color: #0F172A;">{{ $quiz->lesson->title }}</div>
                    <div class="small text-muted">{{ $questions->count() }} questions &middot; {{ $attempt->total_marks }} marks</div>
                </div>
                <div class="d-flex flex-wrap align-items-center gap-2">
                    @if ($attempt->expires_at)
                        <span class="badge-count-pill" id="quiz-timer" data-expires-at="{{ $attempt->expires_at->toIso8601String() }}">
                            Time limit: {{ $quiz->time_limit_minutes }} min
                        </span>
                    @endif
                    <span class="badge-count-pill">Attempt #{{ $attempt->attempt_number }}</span>
                </div>
            </div>
        </div>

        <form method="POST" action="{{ route('training.my-courses.quizzes.submit', [$course, $quiz, $attempt]) }}">
            @csrf
            @foreach ($questions as $index => $question)
                <fieldset class="admin-card p-4 mb-3">
                    <legend class="fw-semibold small text-uppercase text-muted mb-3">
                        Question {{ $index + 1 }} of {{ $questions->count() }}
                    </legend>
                    <p class="fw-medium mb-3" style="font-size: 15px; color: #0F172A; white-space: pre-line;">
                        {{ $question->question_text }}
                    </p>
                    <div class="d-flex flex-column gap-2">
                        @foreach ($question->options as $option)
                            <label class="p-3 rounded-3 border d-flex align-items-center gap-2 bg-white" style="cursor: pointer;">
                                <input type="radio"
                                       name="answers[{{ $question->id }}][option_id]"
                                       value="{{ $option->id }}"
                                       class="form-check-input mt-0">
                                <span style="font-size: 14px; color: #1E293B;">{{ $option->option_text }}</span>
                            </label>
                        @endforeach
                    </div>
                </fieldset>
            @endforeach

            <div class="admin-card p-4 d-flex flex-wrap justify-content-between align-items-center gap-3">
                <span class="small text-muted">You can review your answers after submitting.</span>
                <button type="submit" class="btn-primary-pill border-0">Submit Quiz &rarr;</button>
            </div>
        </form>
    </div>

    @if ($attempt->expires_at)
        <script>
            (function () {
                const el = document.getElementById('quiz-timer');
                if (!el) return;
                const expiresAt = new Date(el.dataset.expiresAt).getTime();
                function update() {
                    const remaining = Math.max(0, Math.floor((expiresAt - Date.now()) / 1000));
                    const mins = Math.floor(remaining / 60);
                    const secs = String(remaining % 60).padStart(2, '0');
                    el.textContent = remaining > 0 ? `Time left: ${mins}:${secs}` : 'Time expired';
                }
                update();
                setInterval(update, 1000);
            })();
        </script>
    @endif
</x-trainee-layout>
