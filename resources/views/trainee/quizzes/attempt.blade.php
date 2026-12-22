<x-trainee-layout>
    <x-slot name="header">
        <h1 class="editorial-title mb-0" style="font-family: var(--font-serif-display); font-size: 1.65rem; font-weight: 400; color: #111827;">
            {{ $quiz->title }} &mdash; Attempt #{{ $attempt->attempt_number }}
        </h1>
    </x-slot>

    <div class="py-3 w-100"
         @if ($remainingSeconds !== null)
             x-data="{
                 remaining: {{ (int) $remainingSeconds }},
                 interval: null,
                 init() {
                     this.interval = setInterval(() => {
                         if (this.remaining <= 1) {
                             clearInterval(this.interval);
                             this.remaining = 0;
                             this.$refs.quizForm.submit();
                         } else {
                             this.remaining--;
                         }
                     }, 1000);
                 },
                 formatted() {
                     const mins = Math.floor(this.remaining / 60);
                     const secs = this.remaining % 60;
                     return String(mins).padStart(2, '0') + ':' + String(secs).padStart(2, '0');
                 }
             }"
         @endif>

        <!-- Sticky Timer & Quiz Header -->
        <div class="admin-card p-3 p-md-4 mb-4 sticky-top" style="top: 64px; z-index: 1010;">
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-3">
                <div>
                    <div class="fw-semibold" style="color: #0F172A;">{{ $quiz->title }}</div>
                    <div class="small text-muted">{{ $questions->count() }} Questions &middot; Total Marks: {{ $attempt->total_marks }} (Pass: {{ $quiz->passing_marks }})</div>
                </div>
                <div class="d-flex align-items-center gap-3">
                    @if ($remainingSeconds !== null)
                        <div class="px-3 py-1.5 rounded-pill border fw-semibold font-monospace"
                             :class="remaining <= 60 ? 'bg-danger text-white border-danger' : 'bg-light text-dark'">
                            Time Left: <span x-text="formatted()"></span>
                        </div>
                    @else
                        <span class="badge-count-pill">Untimed</span>
                    @endif
                </div>
            </div>
        </div>

        <form x-ref="quizForm" method="POST" action="{{ route('training.my-courses.quizzes.submit', [$course, $quiz, $attempt]) }}">
            @csrf

            @foreach ($questions as $idx => $question)
                <div class="admin-card p-4 mb-3">
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <span class="fw-semibold small text-uppercase text-muted">
                            Question {{ $idx + 1 }} of {{ $questions->count() }} &middot; {{ $question->typeLabel() }}
                        </span>
                        <span class="badge-count-pill">{{ $question->marks }} {{ Str::plural('mark', $question->marks) }}</span>
                    </div>

                    <p class="fw-medium mb-3" style="font-size: 15px; color: #0F172A; white-space: pre-line;">{{ $question->question_text }}</p>

                    @if ($question->question_type === 'single_choice')
                        <div class="d-flex flex-column gap-2">
                            @foreach ($question->options as $opt)
                                <label class="p-3 rounded-3 border d-flex align-items-center gap-2.5 bg-white" style="cursor: pointer;">
                                    <input type="radio"
                                           name="answers[{{ $question->id }}][option_id]"
                                           value="{{ $opt->id }}"
                                           class="form-check-input mt-0">
                                    <span style="font-size: 14px; color: #1E293B;">{{ $opt->option_text }}</span>
                                </label>
                            @endforeach
                        </div>
                    @elseif ($question->question_type === 'multiple_choice')
                        <div class="d-flex flex-column gap-2">
                            @foreach ($question->options as $opt)
                                <label class="p-3 rounded-3 border d-flex align-items-center gap-2.5 bg-white" style="cursor: pointer;">
                                    <input type="checkbox"
                                           name="answers[{{ $question->id }}][option_ids][]"
                                           value="{{ $opt->id }}"
                                           class="form-check-input mt-0">
                                    <span style="font-size: 14px; color: #1E293B;">{{ $opt->option_text }}</span>
                                </label>
                            @endforeach
                        </div>
                    @elseif ($question->question_type === 'true_false')
                        <div class="d-flex gap-3">
                            <label class="p-3 px-4 rounded-3 border d-flex align-items-center gap-2 bg-white" style="cursor: pointer;">
                                <input type="radio" name="answers[{{ $question->id }}][boolean_answer]" value="1" class="form-check-input mt-0">
                                <span style="font-size: 14px;">True</span>
                            </label>
                            <label class="p-3 px-4 rounded-3 border d-flex align-items-center gap-2 bg-white" style="cursor: pointer;">
                                <input type="radio" name="answers[{{ $question->id }}][boolean_answer]" value="0" class="form-check-input mt-0">
                                <span style="font-size: 14px;">False</span>
                            </label>
                        </div>
                    @elseif ($question->question_type === 'short_answer')
                        <textarea name="answers[{{ $question->id }}][text_answer]" rows="4" class="form-control rounded-3" placeholder="Write your answer here..."></textarea>
                    @elseif ($question->question_type === 'coding')
                        <textarea name="answers[{{ $question->id }}][code_answer]" rows="6" class="form-control rounded-3 font-monospace small" placeholder="Write your code here...">{{ $question->starter_code }}</textarea>
                    @endif
                </div>
            @endforeach

            <div class="admin-card p-4 mt-4 d-flex justify-content-between align-items-center">
                <span class="small text-muted">Review your answers before submitting.</span>
                <button type="submit" class="btn-primary-pill border-0" onclick="return confirm('Submit your quiz attempt now?');">
                    Submit Quiz &rarr;
                </button>
            </div>
        </form>
    </div>
</x-trainee-layout>
