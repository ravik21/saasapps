<x-app-layout>
    <x-slot name="header">
        <h1 class="editorial-title mb-0" style="font-family: var(--font-serif-display); font-size: 1.85rem; font-weight: 400; color: #111827;">
            Quiz Attempt Review
        </h1>
    </x-slot>

    <div class="py-3 w-100">
        @if (session('success'))
            <div class="mb-4 d-flex align-items-center justify-content-between p-3 rounded-3" style="background-color: #ECFDF5; border: 1px solid #A7F3D0; color: #065F46; font-size: 13.5px;">
                <span>{{ session('success') }}</span>
                <button type="button" class="btn-close btn-close-sm" onclick="this.parentElement.remove()" aria-label="Close" style="font-size: 10px;"></button>
            </div>
        @endif

        <div class="d-flex justify-content-between align-items-center py-2 mb-4">
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb admin-breadcrumb mb-0">
                    <li class="breadcrumb-item"><a href="{{ route('admin.training.quizzes.index') }}">Quizzes</a></li>
                    <li class="breadcrumb-item"><a href="{{ route('admin.training.quizzes.show', $attempt->quiz) }}">{{ $attempt->quiz->title }}</a></li>
                    <li class="breadcrumb-item active">{{ $attempt->user?->name }} (Attempt #{{ $attempt->attempt_number }})</li>
                </ol>
            </nav>
            <a href="{{ route('admin.training.quizzes.show', $attempt->quiz) }}" class="btn-action-edit">&larr; Back to Quiz</a>
        </div>

        <!-- Summary -->
        <div class="admin-card p-4 mb-4">
            <div class="row g-3">
                <div class="col-md-3">
                    <div class="small text-muted">Trainee</div>
                    <div class="fw-semibold">{{ $attempt->user?->name }}</div>
                </div>
                <div class="col-md-3">
                    <div class="small text-muted">Score</div>
                    <div class="fw-semibold">{{ $attempt->score }} / {{ $attempt->total_marks }} ({{ number_format($attempt->percentage, 1) }}%)</div>
                </div>
                <div class="col-md-3">
                    <div class="small text-muted">Status</div>
                    <div><span class="badge-count-pill">{{ ucfirst(str_replace('_', ' ', $attempt->status)) }}</span></div>
                </div>
                <div class="col-md-3">
                    <div class="small text-muted">Submitted At</div>
                    <div class="fw-medium">{{ $attempt->submitted_at?->format('M d, Y H:i') ?: 'Not submitted' }}</div>
                </div>
            </div>
        </div>

        <form method="POST" action="{{ route('admin.training.quiz-attempts.evaluate', $attempt) }}">
            @csrf

            @foreach ($attempt->quiz->questions as $idx => $question)
                @php
                    $answer = $answersByQuestion->get($question->id);
                @endphp
                <div class="admin-card p-4 mb-3">
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <span class="fw-semibold small text-uppercase text-muted">Question {{ $idx + 1 }} &middot; {{ $question->typeLabel() }}</span>
                        <span class="badge-count-pill">
                            Awarded: {{ $answer?->marks_awarded !== null ? $answer->marks_awarded : 'Pending' }} / {{ $question->marks }}
                        </span>
                    </div>
                    <p class="fw-medium mb-3" style="white-space: pre-line;">{{ $question->question_text }}</p>

                    @if (in_array($question->question_type, ['single_choice', 'multiple_choice'], true))
                        @php $selectedIds = collect($answer?->selected_option_ids ?? [])->map(fn ($v) => (int) $v); @endphp
                        <div class="d-flex flex-column gap-1.5">
                            @foreach ($question->options as $opt)
                                @php $isSelected = $selectedIds->contains((int) $opt->id); @endphp
                                <div class="p-2 rounded-2 border small d-flex justify-content-between"
                                     style="{{ $opt->is_correct ? 'background-color: #ECFDF5; border-color: #A7F3D0 !important;' : ($isSelected ? 'background-color: #FEF2F2; border-color: #FECACA !important;' : 'background-color: #FFFFFF;') }}">
                                    <span>{{ $isSelected ? '● ' : '○ ' }}{{ $opt->option_text }}</span>
                                    @if ($opt->is_correct)
                                        <span class="text-success fw-semibold">Correct Answer</span>
                                    @elseif ($isSelected)
                                        <span class="text-danger fw-semibold">Trainee Selected</span>
                                    @endif
                                </div>
                            @endforeach
                        </div>
                    @elseif ($question->question_type === 'true_false')
                        <div class="small">
                            Trainee Answer:
                            <strong>{{ $answer && $answer->boolean_answer !== null ? ($answer->boolean_answer ? 'True' : 'False') : 'No answer' }}</strong>
                            &middot;
                            Correct Answer: <strong>{{ $question->true_false_answer ? 'True' : 'False' }}</strong>
                        </div>
                    @else
                        <div class="p-3 rounded-3 border bg-light mb-3 small" style="white-space: pre-wrap;">{{ $answer?->text_answer ?: $answer?->code_answer ?: 'No answer provided.' }}</div>
                        <div class="row g-2">
                            <div class="col-md-3">
                                <label class="form-label small fw-semibold text-uppercase">Marks (Max {{ $question->marks }})</label>
                                <input type="number" step="0.5" min="0" max="{{ $question->marks }}" name="marks[{{ $question->id }}]" value="{{ old('marks.' . $question->id, $answer?->marks_awarded ?? 0) }}" class="form-control rounded-3">
                            </div>
                            <div class="col-md-9">
                                <label class="form-label small fw-semibold text-uppercase">Reviewer Feedback</label>
                                <input type="text" name="reviewer_feedback[{{ $question->id }}]" value="{{ old('reviewer_feedback.' . $question->id, $answer?->reviewer_feedback) }}" class="form-control rounded-3">
                            </div>
                        </div>
                    @endif
                </div>
            @endforeach

            <div class="admin-card p-4 mt-4">
                <label class="form-label small fw-semibold text-uppercase">Overall Attempt Feedback</label>
                <textarea name="feedback" rows="3" class="form-control rounded-3 mb-3">{{ old('feedback', $attempt->feedback) }}</textarea>
                <div class="d-flex justify-content-end">
                    <button type="submit" class="btn-primary-pill border-0">Save Evaluation</button>
                </div>
            </div>
        </form>
    </div>
</x-app-layout>
